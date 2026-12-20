<?php

namespace Tests\Feature;

use App\Enums\AccountRole;
use App\Enums\BookingStatus;
use App\Enums\CreditMovement;
use App\Models\Availability;
use App\Models\Booking;
use App\Models\CreditTransaction;
use App\Models\SkillCategory;
use App\Models\SkillOffering;
use App\Models\User;
use App\Services\Admin\IntegrityAudit;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AcademicDemoTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'AcademicSamplePassphrase!';

    public function test_academic_demo_from_registration_to_administration(): void
    {
        config(['timebank.starter_credit_minutes' => 60]);
        Storage::fake('local');
        $learner = $this->registerMember('demo_learner');
        $this->post(route('logout'))->assertRedirect();
        $tutor = $this->registerMember('demo_tutor');
        $this->patch(route('workspace.profile.update'), [
            'name' => 'Demo Tutor', 'bio' => 'I teach sketching.', 'avatar' => $this->png('portrait.png'),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('I teach sketching.', $tutor->profile()->firstOrFail()->bio);

        $category = SkillCategory::where('name', 'Other')->sole();
        $this->get(route('workspace.skills.create'))->assertOk()->assertSee('Other');
        $this->post(route('workspace.skills.store'), [
            'title' => 'Sketch from Objects', 'description' => 'Practice drawing the shapes of everyday objects.',
            'skill_category_id' => $category->id, 'level' => 'beginner', 'duration_minutes' => 30,
            'is_active' => true, 'cover' => $this->png('sketch.png'),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $skill = SkillOffering::where('title', 'Sketch from Objects')->sole();
        Storage::disk('local')->assertExists($skill->cover_image_path);
        $start = CarbonImmutable::tomorrow(config('timebank.timezone'))->setHour(10);
        foreach ([$start, $start->addHour()] as $slotStart) {
            $this->post(route('workspace.availability.store'), [
                'skill_id' => $skill->id, 'starts_at' => $slotStart->format('Y-m-d\TH:i'),
                'ends_at' => $slotStart->addMinutes(30)->format('Y-m-d\TH:i'),
            ])->assertRedirect()->assertSessionHasNoErrors();
        }
        [$first, $second] = Availability::orderBy('starts_at')->get()->all();

        $this->post(route('logout'))->assertRedirect();
        $this->post(route('login.store'), ['identifier' => $learner->email, 'password' => self::PASSWORD])
            ->assertRedirect(route('workspace'));
        $this->get(route('workspace.explore', ['q' => 'Sketch', 'category' => $category->id]))->assertOk()->assertSee($skill->title);
        $this->get(route('workspace.explore.book', [$skill, $first]))->assertOk();
        $this->book($skill, $first);
        $booking = Booking::sole();
        $this->assertBalance($learner, 30, 30);
        $this->get(route('workspace.schedule'))->assertOk()->assertSee($skill->title);

        $this->switchMember($tutor);
        $this->post(route('workspace.materials.store', $booking), ['material_file' => $this->png('worksheet.png')])
            ->assertRedirect()->assertSessionHas('status', 'Learning material uploaded.');
        $material = $booking->learningSession->materials()->sole();
        $download = route('workspace.materials.download', [$booking, $material]);
        $outsider = User::factory()->create(['password' => Hash::make(self::PASSWORD)]);
        $this->switchMember($outsider);
        $this->get($download)->assertForbidden();
        $this->switchMember($learner);
        $this->get($download)->assertOk()->assertDownload('worksheet.png');
        $this->switchMember($tutor);
        $this->patch(route('workspace.materials.update', [$booking, $material]), [
            'material_file' => $this->png('updated-worksheet.png'),
        ])->assertRedirect()->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($material->storage_path);
        $this->switchMember($learner);
        $this->get($download)->assertOk()->assertDownload('updated-worksheet.png');
        $this->switchMember($tutor);
        $this->delete(route('workspace.materials.destroy', [$booking, $material]), ['confirm' => true])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertModelMissing($material);

        $this->travelTo($booking->starts_at);
        $this->post(route('workspace.bookings.start', $booking))->assertRedirect()->assertSessionHasNoErrors();
        $this->get(route('workspace.bookings.show', $booking))->assertSee('End session early');
        $this->travelTo($booking->starts_at->addMinutes(12));
        $this->post(route('workspace.bookings.end', $booking))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(BookingStatus::AwaitingConfirmation, $booking->fresh()->status);
        $this->assertBalance($learner, 30, 30);
        $this->assertBalance($tutor, 60, 0);
        $this->assertSame(1, $booking->creditTransactions()->count());
        $this->switchMember($learner);
        $this->get(route('workspace.bookings.show', $booking))->assertOk()->assertSee('Submit review and release credits')
            ->assertSee('0.2 Time Credits')->assertSee('0.3 Time Credits');
        $this->postJson(route('workspace.bookings.confirm', $booking))->assertJsonValidationErrors('rating');
        $this->postJson(route('workspace.bookings.confirm', $booking), ['rating' => 6])->assertJsonValidationErrors('rating');
        $this->assertBalance($learner, 30, 30);
        $this->assertBalance($tutor, 60, 0);
        $review = ['rating' => 5, 'comment' => 'The tutor explained each step clearly.'];
        $this->post(route('workspace.bookings.confirm', $booking), $review)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('learning_sessions', [
            'booking_id' => $booking->id, 'billed_minutes' => 12, 'learner_rating' => 5, 'learner_comment' => $review['comment'],
        ]);
        $this->assertSame(BookingStatus::Completed, $booking->fresh()->status);
        $this->assertBalance($learner, 48, 0);
        $this->assertBalance($tutor, 72, 0);
        $this->postJson(route('workspace.bookings.confirm', $booking), $review)->assertJsonValidationErrors('session');
        $this->assertSame(3, $booking->creditTransactions()->count());
        $this->get(route('workspace.wallet'))->assertOk()->assertSee(CreditMovement::SettlementDebit->label())->assertViewHas('spent', 12);
        $this->get(route('workspace'))->assertOk()->assertSee('Completed sessions')
            ->assertViewHas('completedLearning', 1)->assertViewHas('learnedMinutes', 12);
        $this->switchMember($tutor);
        $this->get(route('workspace.bookings.show', $booking))->assertOk()->assertSee($review['comment']);
        $this->get(route('workspace.wallet'))->assertOk()->assertSee(CreditMovement::SettlementCredit->label())->assertViewHas('earned', 12);
        $this->post(route('workspace.materials.store', $booking), ['material_file' => $this->png('late.png')])->assertForbidden();

        $this->switchMember($learner);
        $this->book($skill, $second);
        $cancelled = Booking::where('availability_id', $second->id)->sole();
        $this->assertBalance($learner, 18, 30);
        $this->post(route('workspace.bookings.cancel', $cancelled))->assertRedirect()->assertSessionHasNoErrors();
        $this->postJson(route('workspace.bookings.cancel', $cancelled))->assertUnprocessable();
        $this->assertBalance($learner, 48, 0);
        $this->assertSame(1, CreditTransaction::where('booking_id', $cancelled->id)->where('type', CreditMovement::Refund)->count());
        $this->get(route('admin.overview'))->assertForbidden();

        $this->post(route('logout'))->assertRedirect();
        $admin = User::factory()->create(['role' => AccountRole::Admin, 'password' => Hash::make(self::PASSWORD)]);
        $this->post(route('login.store'), ['identifier' => $admin->username, 'password' => self::PASSWORD])->assertRedirect(route('admin.overview'));
        $this->get(route('admin.overview'))->assertOk()->assertSee('Upcoming sessions')
            ->assertViewHas('metrics', fn (array $metrics) => $metrics['Completed sessions'] === 1
                && $metrics['Cancelled sessions'] === 1 && $metrics['Upcoming sessions'] === 0);
        $this->post(route('admin.categories.store'), ['name' => 'Academic Portfolio'])->assertRedirect()->assertSessionHasNoErrors();
        $this->get(route('admin.users.index'))->assertOk()->assertSee('Demo Tutor');
        $this->get(route('admin.bookings.show', $booking))->assertOk()->assertSee($skill->title);
        $ledger = $this->get(route('admin.credits.index'))->assertOk();
        $ledger->assertSee('Credits returned');
        $this->get(route('admin.storage.index'))->assertOk()->assertSee('Skill covers');
        $this->assertSame(0, array_sum(array_column(app(IntegrityAudit::class)->findings(), 'count')));
    }

    private function registerMember(string $username): User
    {
        $this->post(route('register.store'), [
            'name' => $username, 'username' => $username, 'email' => $username.'@example.test',
            'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD,
        ])->assertRedirect(route('workspace'));
        $member = User::where('username', $username)->sole();
        $this->assertModelExists($member->profile);
        $this->assertBalance($member, 60, 0);
        $this->assertDatabaseHas('credit_transactions', [
            'wallet_id' => $member->wallet->id, 'type' => CreditMovement::StarterGrant->value, 'available_delta_minutes' => 60,
        ]);
        $this->get(route('workspace'))->assertOk();

        return $member;
    }

    private function switchMember(User $member): void
    {
        $this->post(route('logout'))->assertRedirect();
        $this->post(route('login.store'), ['identifier' => $member->username, 'password' => self::PASSWORD])
            ->assertRedirect(route('workspace'));
    }

    private function book(SkillOffering $skill, Availability $slot): void
    {
        $this->post(route('workspace.bookings.store'), ['skill_id' => $skill->id, 'availability_id' => $slot->id])
            ->assertRedirect()->assertSessionHasNoErrors();
    }

    private function assertBalance(User $member, int $available, int $reserved): void
    {
        $this->assertDatabaseHas('wallets', ['user_id' => $member->id, 'available_minutes' => $available, 'reserved_minutes' => $reserved]);
    }

    private function png(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jR1sAAAAASUVORK5CYII=',
        ));
    }
}
