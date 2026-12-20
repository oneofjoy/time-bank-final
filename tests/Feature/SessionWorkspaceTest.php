<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\CreditMovement;
use App\Models\Booking;
use App\Models\CreditTransaction;
use App\Models\LearningSession;
use App\Models\SkillOffering;
use App\Models\User;
use App\Models\Wallet;
use App\Support\WorkspaceTime;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_participants_can_view_a_session_and_only_the_tutor_can_edit_a_safe_meeting_url(): void
    {
        $booking = Booking::factory()->create();
        $session = LearningSession::factory()->for($booking)->create();
        $details = route('workspace.bookings.show', $booking);
        $meeting = route('workspace.bookings.meeting', $booking);
        $url = 'https://meeting.example.test/phase-six';

        $this->get($details)->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->create())->get($details)->assertForbidden()->assertDontSee($url);
        $this->patchJson($meeting, ['meeting_url' => $url])->assertForbidden();
        $this->actingAs($booking->learner)->patchJson($meeting, ['meeting_url' => $url])->assertForbidden();
        $this->actingAs($booking->tutor)->patchJson($meeting, ['meeting_url' => 'javascript:alert(1)'])->assertJsonValidationErrors('meeting_url');
        $this->patchJson($meeting, ['meeting_url' => 'https://user:secret@meeting.example.test/a'])->assertJsonValidationErrors('meeting_url');
        $this->patch($meeting, ['meeting_url' => $url])->assertRedirect($details);
        $this->assertSame($url, $session->refresh()->meeting_url);

        $this->actingAs($booking->learner)->get($details)->assertOk()->assertSee($url)->assertDontSee($booking->tutor->email);
        $this->actingAs($booking->tutor)->get($details)->assertOk()->assertSee($url)->assertDontSee($booking->learner->email);
        $booking->forceFill(['status' => BookingStatus::AwaitingConfirmation])->save();
        $this->get($details)->assertOk()->assertDontSee($url);
        $this->patchJson($meeting, ['meeting_url' => $url])->assertJsonValidationErrors('meeting_url');

        $booking->forceFill(['status' => BookingStatus::Scheduled])->save();
        $session->forceFill(['meeting_url' => 'javascript:alert(2)'])->save();
        $this->actingAs($booking->learner)->get($details)->assertOk()->assertDontSee('javascript:alert(2)');
    }

    public function test_learning_teaching_and_schedule_are_scoped_and_support_status_role_and_date_filters(): void
    {
        $member = User::factory()->create();
        $learning = Booking::factory()->for($member, 'learner')->create(['skill_title' => 'Learning appointment']);
        $teaching = Booking::factory()->create(['tutor_id' => $member->id, 'skill_offering_id' => $member->skillOfferings()->create([
            'title' => 'Skill taught', 'description' => 'Description', 'skill_category_id' => $learning->skillOffering->skill_category_id, 'level' => 'beginner', 'duration_minutes' => 60,
        ])->id, 'skill_title' => 'Teaching appointment']);
        $cancelled = Booking::factory()->for($member, 'learner')->create([
            'skill_title' => 'Cancelled appointment', 'status' => BookingStatus::Cancelled,
            'cancelled_by' => $member->id, 'cancelled_at' => now(),
        ]);
        $hidden = Booking::factory()->create(['skill_title' => 'Private outsider session']);
        $this->actingAs($member)->get(route('workspace.learning'))->assertOk()->assertSee($learning->skill_title)
            ->assertSee($cancelled->skill_title)->assertDontSee($teaching->skill_title)->assertDontSee($hidden->skill_title);
        $this->get(route('workspace.learning', ['status' => 'cancelled']))->assertOk()
            ->assertSee($cancelled->skill_title)->assertDontSee($learning->skill_title);
        $this->get(route('workspace.teaching'))->assertOk()->assertSee($teaching->skill_title)->assertDontSee($learning->skill_title);
        $this->get(route('workspace.schedule'))->assertOk()->assertSee($learning->skill_title)->assertSee($teaching->skill_title)
            ->assertDontSee($cancelled->skill_title)->assertDontSee($hidden->skill_title);
        $day = WorkspaceTime::local($learning->starts_at)->toDateString();
        $this->get(route('workspace.schedule', ['role' => 'learning', 'from' => $day, 'to' => $day]))
            ->assertOk()->assertSee($learning->skill_title)->assertDontSee($teaching->skill_title);
        $this->get(route('workspace.schedule', ['to' => now()->subDays(3)->toDateString()]))->assertOk()->assertSee('No appointments match');
    }

    public function test_wib_slot_input_and_schedule_use_the_local_date_across_utc_midnight(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-20 17:10:00', 'UTC'));
        $skill = SkillOffering::factory()->create(['duration_minutes' => 17, 'is_active' => true]);
        $learner = User::factory()->create();
        Wallet::factory()->for($learner)->create(['available_minutes' => 30]);

        $this->actingAs($skill->tutor)->post(route('workspace.availability.store'), [
            'skill_id' => $skill->id, 'starts_at' => '2026-12-21T00:05', 'ends_at' => '2026-12-21T00:22',
        ])->assertSessionHasErrors('starts_at');
        $this->post(route('workspace.availability.store'), [
            'skill_id' => $skill->id, 'starts_at' => '2026-12-21T00:30', 'ends_at' => '2026-12-21T00:47',
        ])->assertSessionHasNoErrors();
        $slot = $skill->tutor->availabilities()->sole();
        $this->assertSame('2026-12-20 17:30:00', $slot->starts_at->toDateTimeString());
        $this->get(route('workspace.availability.edit', $slot))->assertOk()->assertSee('2026-12-21T00:30');

        $this->actingAs($learner)->get(route('workspace.explore', ['duration' => 17]))->assertOk()->assertSee($skill->title);
        $this->post(route('workspace.bookings.store'), ['skill_id' => $skill->id, 'availability_id' => $slot->id])
            ->assertSessionHasNoErrors();
        $this->assertSame(17, Booking::sole()->duration_minutes);
        $this->get(route('workspace.schedule', ['from' => '2026-12-21', 'to' => '2026-12-21']))
            ->assertOk()->assertSee($skill->title)->assertSee('Monday, 21 Dec 2026')->assertSee('00:30 WIB');
        $this->get(route('workspace.schedule', ['from' => '2026-12-20', 'to' => '2026-12-20']))
            ->assertOk()->assertDontSee($skill->title);
    }

    public function test_wallet_filters_and_totals_count_only_settlements(): void
    {
        $member = User::factory()->create();
        $wallet = Wallet::factory()->for($member)->create(['available_minutes' => 90, 'reserved_minutes' => 30]);
        CreditTransaction::factory()->for($wallet)->create(['available_delta_minutes' => 60]);
        $spent = Booking::factory()->for($member, 'learner')->create(['skill_title' => 'Completed lesson', 'status' => BookingStatus::Completed, 'duration_minutes' => 30]);
        $held = Booking::factory()->for($member, 'learner')->create(['skill_title' => 'Held appointment', 'duration_minutes' => 30]);
        $earned = Booking::factory()->create(['tutor_id' => $member->id, 'skill_offering_id' => $member->skillOfferings()->create([
            'title' => 'Teaching credit source', 'description' => 'Description', 'skill_category_id' => $spent->skillOffering->skill_category_id, 'level' => 'beginner', 'duration_minutes' => 60,
        ])->id, 'skill_title' => 'Completed teaching', 'status' => BookingStatus::Completed]);
        $refunded = Booking::factory()->for($member, 'learner')->create([
            'skill_title' => 'Refunded appointment', 'status' => BookingStatus::Cancelled, 'cancelled_by' => $member->id, 'cancelled_at' => now(),
        ]);

        foreach ([
            [$spent, CreditMovement::SettlementDebit, 0, -30],
            [$held, CreditMovement::Reserve, -30, 30],
            [$earned, CreditMovement::SettlementCredit, 60, 0],
            [$refunded, CreditMovement::Refund, 30, -30],
        ] as [$booking, $type, $available, $reserved]) {
            CreditTransaction::forceCreate(['wallet_id' => $wallet->id, 'booking_id' => $booking->id, 'type' => $type, 'available_delta_minutes' => $available, 'reserved_delta_minutes' => $reserved]);
        }
        $other = CreditTransaction::factory()->create(['available_delta_minutes' => 6000]);
        $this->actingAs($member)->get(route('workspace.wallet'))->assertOk()
            ->assertViewHas('earned', 60)->assertViewHas('spent', 30)
            ->assertSee('Credits returned')->assertSee(route('workspace.bookings.show', $spent))->assertDontSee('+100')
            ->assertViewHas('transactions', fn ($list) => ! $list->getCollection()->contains($other));
        $this->get(route('workspace.wallet', ['type' => 'reserve']))->assertOk()
            ->assertSee($held->skill_title)->assertDontSee($spent->skill_title)->assertDontSee($refunded->skill_title);
    }
}
