<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Availability;
use App\Models\Booking;
use App\Models\LearningSession;
use App\Models\SkillOffering;
use App\Models\User;
use App\Support\WorkspaceTime;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvailabilityManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_create_edit_and_remove_unbooked_slots_including_adjacent_slots(): void
    {
        $skill = SkillOffering::factory()->create(['duration_minutes' => 60, 'is_active' => true]);
        $owner = $skill->tutor;
        $start = CarbonImmutable::tomorrow()->setHour(12);
        $this->actingAs($owner)->get(route('workspace.availability.create'))->assertOk()->assertSee($skill->title);
        $this->post(route('workspace.availability.store'), $this->timeRange($skill, $start))
            ->assertRedirectToRoute('workspace.availability')->assertSessionHasNoErrors();
        $first = $owner->availabilities()->sole();
        $this->post(route('workspace.availability.store'), $this->timeRange($skill, $start->addHour()))
            ->assertRedirectToRoute('workspace.availability')->assertSessionHasNoErrors();
        $this->get(route('workspace.availability'))->assertOk()->assertSee('Open');
        $this->get(route('workspace.availability.edit', $first))->assertOk()->assertSee('Edit teaching slot');
        $this->patch(route('workspace.availability.update', $first), $this->timeRange($skill, $start->addHours(2)))
            ->assertRedirectToRoute('workspace.availability')->assertSessionHasNoErrors();
        $this->assertEquals($start->addHours(2), $first->refresh()->starts_at);

        $this->delete(route('workspace.availability.destroy', $first), ['confirm' => '1'])
            ->assertRedirectToRoute('workspace.availability')->assertSessionHasNoErrors();
        $this->assertModelMissing($first);
    }

    public function test_invalid_past_mismatched_inactive_and_foreign_skill_slots_are_rejected(): void
    {
        $skill = SkillOffering::factory()->create(['duration_minutes' => 60, 'is_active' => true]);
        $foreign = SkillOffering::factory()->create(['duration_minutes' => 60, 'is_active' => true]);
        $inactive = SkillOffering::factory()->for($skill->tutor, 'tutor')->create(['duration_minutes' => 60, 'is_active' => false]);
        $start = CarbonImmutable::tomorrow()->setHour(12);
        $this->actingAs($skill->tutor);
        $this->post(route('workspace.availability.store'), $this->timeRange($skill, $start, -60))->assertSessionHasErrors('ends_at');
        $this->post(route('workspace.availability.store'), $this->timeRange($skill, $start, 30))->assertSessionHasErrors('ends_at');
        $this->post(route('workspace.availability.store'), $this->timeRange($skill, $start->subDays(2)))->assertSessionHasErrors('starts_at');
        $this->post(route('workspace.availability.store'), $this->timeRange($foreign, $start))->assertSessionHasErrors('skill_id');
        $this->post(route('workspace.availability.store'), $this->timeRange($inactive, $start))->assertSessionHasErrors('skill_id');
        $this->assertDatabaseCount('availabilities', 0);
    }

    public function test_overlapping_slots_and_cross_role_bookings_are_rejected(): void
    {
        $skill = SkillOffering::factory()->create(['duration_minutes' => 60, 'is_active' => true]);
        $taught = Booking::factory()->for($skill, 'skillOffering')->create();
        $learned = Booking::factory()->for($skill->tutor, 'learner')->create();
        $this->actingAs($skill->tutor);
        $this->post(route('workspace.availability.store'), $this->timeRange($skill, $taught->starts_at->addMinutes(15)))
            ->assertSessionHasErrors('starts_at');
        $this->post(route('workspace.availability.store'), $this->timeRange($skill, $learned->starts_at->subMinutes(20)))
            ->assertSessionHasErrors('starts_at');
        $this->assertDatabaseCount('availabilities', 2);
    }

    public function test_completed_slot_that_already_started_allows_new_availability_after_midnight(): void
    {
        $midnight = CarbonImmutable::create(2026, 12, 21, 0, 0, 0, 'Asia/Jakarta')->utc();
        $this->travelTo($midnight->addMinutes(4));
        $skill = SkillOffering::factory()->create(['duration_minutes' => 15, 'is_active' => true]);
        $oldSlot = Availability::factory()->for($skill->tutor, 'tutor')->create([
            'starts_at' => $midnight->subMinute(), 'ends_at' => $midnight->addMinutes(14),
        ]);
        $finished = Booking::factory()->for($oldSlot)->for($skill, 'skillOffering')->create(['status' => BookingStatus::Completed]);
        LearningSession::factory()->for($finished)->create([
            'started_at' => $midnight->subMinutes(23),
            'ended_at' => $midnight->subMinutes(22),
            'confirmed_at' => $midnight->subMinutes(21),
        ]);

        $start = $midnight->addMinutes(6);
        $this->actingAs($skill->tutor)->post(route('workspace.availability.store'), $this->timeRange($skill, $start, 15))
            ->assertRedirectToRoute('workspace.availability')->assertSessionHasNoErrors();
        $this->assertEquals($start, $skill->tutor->availabilities()->open()->sole()->starts_at);
        $this->assertEquals($midnight->addMinutes(14), $oldSlot->refresh()->ends_at);
        $this->assertSame(BookingStatus::Completed, $finished->refresh()->status);
    }

    public function test_booked_slot_history_and_ownership_are_enforced(): void
    {
        $skill = SkillOffering::factory()->create(['duration_minutes' => 60, 'is_active' => true]);
        $booking = Booking::factory()->for($skill, 'skillOffering')->create();
        $slot = $booking->availability;
        $newTime = $this->timeRange($skill, $slot->starts_at->addDays(4));

        $this->actingAs($skill->tutor)->get(route('workspace.availability'))->assertOk()->assertSee('Booked')->assertSee('Booking history');
        $this->patch(route('workspace.availability.update', $slot), $newTime)->assertSessionHasErrors('slot');
        $this->delete(route('workspace.availability.destroy', $slot), ['confirm' => '1'])->assertSessionHasErrors('slot');
        $this->assertSame($booking->starts_at->toDateTimeString(), $slot->refresh()->starts_at->toDateTimeString());
        $this->assertModelExists($booking);

        $this->actingAs(User::factory()->create())->get(route('workspace.availability.edit', $slot))->assertForbidden();
        $this->patch(route('workspace.availability.update', $slot), $newTime)->assertForbidden();
        $this->delete(route('workspace.availability.destroy', $slot), ['confirm' => '1'])->assertForbidden();
    }

    private function timeRange(SkillOffering $skill, CarbonImmutable $start, int $duration = 60): array
    {
        return ['skill_id' => $skill->id, 'starts_at' => WorkspaceTime::format($start, 'Y-m-d\TH:i'), 'ends_at' => WorkspaceTime::format($start->addMinutes($duration), 'Y-m-d\TH:i')];
    }
}
