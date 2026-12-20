<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Availability;
use App\Models\Booking;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TeachingAvailability
{
    public function save(User $member, array $input, ?Availability $slot = null): void
    {
        $timezone = config('timebank.timezone');
        $start = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $input['starts_at'], $timezone)->utc();
        $end = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $input['ends_at'], $timezone)->utc();

        DB::transaction(function () use ($member, $input, $slot, $start, $end): void {
            // The member lock serializes this change with booking writes.
            $tutor = User::query()->lockForUpdate()->findOrFail($member->id);
            $skill = $tutor->skillOfferings()->where('is_active', true)->lockForUpdate()->find($input['skill_id']);
            if (! $skill) {
                throw ValidationException::withMessages(['skill_id' => 'Choose one of your active skills.']);
            }
            if ($slot) {
                $slot = $this->lockedSlot($tutor, $slot);
            }
            if (! $start->isFuture()) {
                throw ValidationException::withMessages(['starts_at' => 'Choose a start time in the future.']);
            }
            if (! $start->addMinutes($skill->duration_minutes)->equalTo($end)) {
                throw ValidationException::withMessages(['ends_at' => "The slot must be exactly {$skill->duration_minutes} minutes for this skill."]);
            }

            $conflicts = $tutor->availabilities()->where('starts_at', '<', $end)->where('ends_at', '>', $start)
                ->where(fn (Builder $slot) => $slot->where('starts_at', '>', now())
                    ->orWhereDoesntHave('bookings', fn (Builder $booking) => $booking->where('status', BookingStatus::Completed)));
            if ($slot) {
                $conflicts->whereKeyNot($slot->id);
            }
            if ($conflicts->exists()) {
                throw ValidationException::withMessages(['starts_at' => 'This time overlaps another teaching slot.']);
            }

            $busy = Booking::query()->forMembers([$tutor->id])->blocking()->overlapping($start, $end)->exists();
            if ($busy) {
                throw ValidationException::withMessages(['starts_at' => 'This time overlaps an existing learning or teaching booking.']);
            }

            ($slot ?? $tutor->availabilities()->make())->fill(['starts_at' => $start, 'ends_at' => $end])->save();
        }, 3);
    }

    public function delete(User $member, Availability $slot): void
    {
        DB::transaction(function () use ($member, $slot): void {
            $tutor = User::query()->lockForUpdate()->findOrFail($member->id);
            $this->lockedSlot($tutor, $slot)->delete();
        }, 3);
    }

    private function lockedSlot(User $tutor, Availability $slot): Availability
    {
        $locked = $tutor->availabilities()->getQuery()->lockForUpdate()->findOrFail($slot->id);
        if ($locked->bookings()->exists()) {
            throw ValidationException::withMessages(['slot' => 'This slot has booking history. Its times and record must be preserved.']);
        }

        return $locked;
    }
}
