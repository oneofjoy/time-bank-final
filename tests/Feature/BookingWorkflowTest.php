<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\CreditMovement;
use App\Models\Availability;
use App\Models\Booking;
use App\Models\CreditTransaction;
use App\Models\SkillOffering;
use App\Models\User;
use App\Models\Wallet;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;

class BookingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_review_and_creation_use_trusted_terms_and_reserve_credits_once(): void
    {
        $learner = $this->member(120);
        [$skill, $slot] = $this->offering($this->member());
        $payload = ['skill_id' => $skill->id, 'availability_id' => $slot->id, 'tutor_id' => $learner->id, 'duration_minutes' => 1, 'cost' => 0, 'status' => 'completed'];

        $this->get(route('workspace.explore.book', [$skill, $slot]))->assertRedirectToRoute('login');
        $this->post(route('workspace.bookings.store'), $payload)->assertRedirectToRoute('login');
        $this->actingAs($learner)->get(route('workspace.explore.book', [$skill, $slot]))
            ->assertOk()->assertSee('Review booking')->assertSee('60 minutes')->assertSee('2 Time Credits');
        $this->post(route('workspace.bookings.store'), $payload)->assertRedirect()->assertSessionHas('status');

        $booking = Booking::sole();
        $this->assertSame($skill->title, $booking->skill_title);
        $this->assertSame($skill->tutor_id, $booking->tutor_id);
        $this->assertSame(60, $booking->duration_minutes);
        $this->assertSame(BookingStatus::Scheduled, $booking->status);
        $this->assertEquals($slot->starts_at, $booking->starts_at);
        $this->assertModelExists($booking->learningSession);
        $this->assertBalance($learner, 60, 60);
        $this->assertMovement($booking, $learner, CreditMovement::Reserve, -60, 60);

        $this->postJson(route('workspace.bookings.store'), $payload)->assertUnprocessable()->assertJsonValidationErrors('availability_id');
        $this->actingAs($this->member(60))->postJson(route('workspace.bookings.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('availability_id');
        $this->assertDatabaseCount('bookings', 1);
        $this->assertDatabaseCount('learning_sessions', 1);
        $this->assertSame(1, $booking->creditTransactions()->count());
    }

    public function test_insufficient_credits_self_booking_inactive_past_and_mismatched_slots_are_rejected(): void
    {
        $learner = $this->member(30);
        [$skill, $slot] = $this->offering($this->member());
        [$own, $ownSlot] = $this->offering($learner);
        [$inactive, $inactiveSlot] = $this->offering($this->member(), active: false);
        [$past, $pastSlot] = $this->offering($this->member(), CarbonImmutable::now()->subHour());

        $this->actingAs($learner)->get(route('workspace.explore.book', [$skill, $slot]))
            ->assertOk()->assertSee('You do not have enough available Time Credits');
        $this->submit($skill, $slot)->assertUnprocessable()->assertJsonValidationErrors('credits');
        $this->submit($own, $ownSlot)->assertUnprocessable()->assertJsonValidationErrors('availability_id');
        $this->submit($inactive, $inactiveSlot)->assertUnprocessable()->assertJsonValidationErrors('availability_id');
        $this->submit($past, $pastSlot)->assertUnprocessable()->assertJsonValidationErrors('availability_id');
        $this->submit($skill, $ownSlot)->assertUnprocessable()->assertJsonValidationErrors('availability_id');

        $slot->update(['ends_at' => $slot->starts_at->addMinutes(30)]);
        $this->submit($skill, $slot)->assertUnprocessable()->assertJsonValidationErrors('availability_id');
        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseCount('learning_sessions', 0);
        $this->assertBalance($learner, 30, 0);
    }

    public function test_schedule_conflicts_include_both_roles_for_each_participant_and_allow_adjacent_slots(): void
    {
        $learner = $this->member(240);
        $tutor = $this->member();
        $third = $this->member(240);
        $start = CarbonImmutable::tomorrow()->setHour(10);
        [$skill, $slot] = $this->offering($tutor, $start);
        [$otherSkill, $otherSlot] = $this->offering($third, $start->addMinutes(30));
        [$learnerSkill, $learnerSlot] = $this->offering($learner, $start->addMinutes(30));
        [$tutorSkill, $overlap] = $this->offering($tutor, $start->addMinutes(15));
        [$adjacentSkill, $adjacent] = $this->offering($tutor, $start->addHour());

        $this->actingAs($learner);
        $this->submit($skill, $slot)->assertRedirect();
        $this->submit($otherSkill, $otherSlot)->assertJsonValidationErrors('availability_id');
        $this->actingAs($third);
        $this->submit($tutorSkill, $overlap)->assertJsonValidationErrors('availability_id');
        $this->submit($learnerSkill, $learnerSlot)->assertJsonValidationErrors('availability_id');
        $this->actingAs($tutor);
        $this->submit($otherSkill, $otherSlot)->assertJsonValidationErrors('availability_id');
        $this->actingAs($learner);
        $this->submit($adjacentSkill, $adjacent)->assertRedirect();
        $this->assertDatabaseCount('bookings', 2);
        $this->assertBalance($learner, 120, 120);
    }

    public function test_participants_complete_and_settle_using_original_booking_cost(): void
    {
        $learner = $this->member(120);
        $tutor = $this->member(30);
        $booking = $this->booked($learner, $tutor);
        $skill = $booking->skillOffering;
        $skill->update(['duration_minutes' => 120, 'title' => 'Updated offering']);

        $this->actingAs($learner)->postJson(route('workspace.bookings.start', $booking))->assertForbidden();
        $this->postJson(route('workspace.bookings.end', $booking))->assertForbidden();
        $this->postJson(route('workspace.bookings.confirm', $booking))->assertJsonValidationErrors('session');
        $this->actingAs($tutor)->postJson(route('workspace.bookings.confirm', $booking))->assertForbidden();
        $this->postJson(route('workspace.bookings.start', $booking))->assertJsonValidationErrors('session');
        $this->postJson(route('workspace.bookings.end', $booking))->assertJsonValidationErrors('session');

        $this->travelTo($booking->starts_at);
        $this->post(route('workspace.bookings.start', $booking))->assertRedirectToRoute('workspace.bookings.show', $booking);
        $this->assertSame(BookingStatus::InProgress, $booking->refresh()->status);
        $this->assertEquals($booking->starts_at, $booking->learningSession->started_at);
        $this->postJson(route('workspace.bookings.start', $booking))->assertJsonValidationErrors('session');
        $this->postJson(route('workspace.bookings.cancel', $booking))->assertJsonValidationErrors('session');

        $this->travelTo($booking->ends_at);
        $this->post(route('workspace.bookings.end', $booking))->assertRedirectToRoute('workspace.bookings.show', $booking);
        $this->assertSame(BookingStatus::AwaitingConfirmation, $booking->refresh()->status);
        $this->assertEquals($booking->ends_at, $booking->learningSession->ended_at);
        $this->assertBalance($learner, 60, 60);
        $this->assertBalance($tutor, 30, 0);

        $this->actingAs($learner)->post(route('workspace.bookings.confirm', $booking))->assertRedirectToRoute('workspace.bookings.show', $booking);
        $this->assertSame(BookingStatus::Completed, $booking->refresh()->status);
        $this->assertEquals($booking->ends_at, $booking->learningSession->confirmed_at);
        $this->assertBalance($learner, 60, 0);
        $this->assertBalance($tutor, 90, 0);
        $this->assertSame(150, (int) Wallet::query()->sum('available_minutes'));
        $this->assertMovement($booking, $learner, CreditMovement::SettlementDebit, 0, -60);
        $this->assertMovement($booking, $tutor, CreditMovement::SettlementCredit, 60, 0);

        $this->postJson(route('workspace.bookings.confirm', $booking))->assertJsonValidationErrors('session');
        $this->postJson(route('workspace.bookings.cancel', $booking))->assertJsonValidationErrors('session');
        $this->actingAs($tutor)->patchJson(route('workspace.bookings.meeting', $booking), ['meeting_url' => 'https://example.test/new'])
            ->assertJsonValidationErrors('meeting_url');
        $this->assertSame(3, $booking->creditTransactions()->count());
        $this->get(route('workspace'))->assertOk()->assertViewHas('taughtMinutes', 60);
        $this->actingAs($learner)->get(route('workspace'))->assertOk()->assertViewHas('learnedMinutes', 60);
    }

    public function test_cancel_by_participant_refunds_once_and_slot_can_be_rebooked(): void
    {
        $learner = $this->member(60);
        $tutor = $this->member();
        $booking = $this->booked($learner, $tutor);
        $other = $this->member(60);
        $this->actingAs($other)->postJson(route('workspace.bookings.cancel', $booking))->assertForbidden();

        $this->actingAs($tutor)->post(route('workspace.bookings.cancel', $booking))->assertRedirectToRoute('workspace.bookings.show', $booking);
        $this->assertSame(BookingStatus::Cancelled, $booking->refresh()->status);
        $this->assertSame($tutor->id, $booking->cancelled_by);
        $this->assertNotNull($booking->cancelled_at);
        $this->assertBalance($learner, 60, 0);
        $this->assertMovement($booking, $learner, CreditMovement::Refund, 60, -60);
        $this->postJson(route('workspace.bookings.cancel', $booking))->assertJsonValidationErrors('session');
        $this->actingAs($learner)->postJson(route('workspace.bookings.confirm', $booking))->assertJsonValidationErrors('session');
        $this->assertSame(2, $booking->creditTransactions()->count());
        $this->assertTrue($tutor->availabilities()->open()->whereKey($booking->availability_id)->exists());

        $this->submit($booking->skillOffering, $booking->availability)->assertRedirect();
        $this->assertDatabaseCount('bookings', 2);
        $this->assertBalance($learner, 0, 60);
    }

    public function test_cancellation_at_scheduled_start_is_rejected(): void
    {
        $learner = $this->member(60);
        $booking = $this->booked($learner, $this->member());
        $this->travelTo($booking->starts_at);
        $this->postJson(route('workspace.bookings.cancel', $booking))->assertJsonValidationErrors('session');
        $this->assertSame(BookingStatus::Scheduled, $booking->refresh()->status);
        $this->assertBalance($learner, 0, 60);
    }

    public function test_refund_refuses_to_make_a_wallet_negative_when_the_reserved_balance_is_missing(): void
    {
        $learner = $this->member(60);
        $booking = $this->booked($learner, $this->member());
        $learner->wallet->forceFill(['reserved_minutes' => 0])->save();

        $this->postJson(route('workspace.bookings.cancel', $booking))->assertJsonValidationErrors('credits');
        $this->assertSame(BookingStatus::Scheduled, $booking->refresh()->status);
        $this->assertSame(1, $booking->creditTransactions()->count());
        $this->assertBalance($learner, 0, 0);
    }

    public function test_a_failed_ledger_insert_rolls_back_booking_and_session(): void
    {
        $learner = $this->member(60);
        [$skill, $slot] = $this->offering($this->member());
        $this->failMovement(CreditMovement::Reserve);
        $this->actingAs($learner)->withoutExceptionHandling();

        try {
            $this->submit($skill, $slot);
            $this->fail('Expected the injected ledger failure.');
        } catch (RuntimeException $failure) {
            $this->assertSame('Injected ledger failure', $failure->getMessage());
        }

        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseCount('learning_sessions', 0);
        $this->assertDatabaseCount('credit_transactions', 0);
        $this->assertBalance($learner, 60, 0);
    }

    public function test_failure_after_learner_debit_rolls_back_both_wallets_and_status(): void
    {
        $learner = $this->member(60);
        $tutor = $this->member();
        $booking = $this->booked($learner, $tutor);
        $this->actingAs($tutor);
        $this->travelTo($booking->starts_at);
        $this->post(route('workspace.bookings.start', $booking))->assertRedirect();
        $this->travelTo($booking->ends_at);
        $this->post(route('workspace.bookings.end', $booking))->assertRedirect();
        $this->failMovement(CreditMovement::SettlementCredit);
        $this->actingAs($learner)->withoutExceptionHandling();

        try {
            $this->postJson(route('workspace.bookings.confirm', $booking));
            $this->fail('Expected the injected ledger failure.');
        } catch (RuntimeException $failure) {
            $this->assertSame('Injected ledger failure', $failure->getMessage());
        }

        $this->assertSame(BookingStatus::AwaitingConfirmation, $booking->refresh()->status);
        $this->assertNull($booking->learningSession->confirmed_at);
        $this->assertBalance($learner, 0, 60);
        $this->assertBalance($tutor, 0, 0);
        $this->assertSame(1, $booking->creditTransactions()->count());
    }

    private function failMovement(CreditMovement $type): void
    {
        Event::listen('eloquent.creating: '.CreditTransaction::class, function (CreditTransaction $entry) use ($type): void {
            if ($entry->type === $type) {
                throw new RuntimeException('Injected ledger failure');
            }
        });
    }

    private function member(int $credits = 0): User
    {
        $member = User::factory()->create();
        Wallet::factory()->for($member)->create(['available_minutes' => $credits]);

        return $member;
    }

    private function offering(User $tutor, ?CarbonImmutable $start = null, bool $active = true): array
    {
        $start ??= CarbonImmutable::tomorrow()->setHour(10);
        $skill = SkillOffering::factory()->for($tutor, 'tutor')->create(['duration_minutes' => 60, 'is_active' => $active]);
        $slot = Availability::factory()->for($tutor, 'tutor')->create(['starts_at' => $start, 'ends_at' => $start->addHour()]);

        return [$skill, $slot];
    }

    private function booked(User $learner, User $tutor): Booking
    {
        [$skill, $slot] = $this->offering($tutor);
        $this->actingAs($learner);
        $this->submit($skill, $slot)->assertRedirect();

        return Booking::sole();
    }

    private function submit(SkillOffering $skill, Availability $slot): TestResponse
    {
        return $this->postJson(route('workspace.bookings.store'), ['skill_id' => $skill->id, 'availability_id' => $slot->id]);
    }

    private function assertBalance(User $member, int $available, int $reserved): void
    {
        $this->assertDatabaseHas('wallets', ['user_id' => $member->id, 'available_minutes' => $available, 'reserved_minutes' => $reserved]);
    }

    private function assertMovement(Booking $booking, User $member, CreditMovement $type, int $available, int $reserved): void
    {
        $this->assertDatabaseHas('credit_transactions', [
            'booking_id' => $booking->id, 'wallet_id' => $member->wallet->id, 'type' => $type->value,
            'available_delta_minutes' => $available, 'reserved_delta_minutes' => $reserved,
        ]);
    }
}
