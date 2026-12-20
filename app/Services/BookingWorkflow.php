<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Availability;
use App\Models\Booking;
use App\Models\LearningSession;
use App\Models\SkillOffering;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class BookingWorkflow
{
    public function __construct(private readonly CreditLedger $ledger) {}

    public function book(User $learner, int $skillId, int $slotId): Booking
    {
        // Find the immutable owner before the transaction so both participants can be locked in order.
        $tutorId = SkillOffering::query()->find($skillId)?->tutor_id;
        if ($tutorId === null || $learner->id === $tutorId) {
            throw ValidationException::withMessages(['availability_id' => 'Choose an active skill from another member.']);
        }

        return $this->transaction(function () use ($learner, $tutorId, $skillId, $slotId): Booking {
            $this->lockParticipants($learner->id, $tutorId);
            $skill = SkillOffering::query()->where('tutor_id', $tutorId)->where('is_active', true)->lockForUpdate()->find($skillId);
            $slot = Availability::query()->where('tutor_id', $tutorId)->lockForUpdate()->find($slotId);

            if (! $skill || ! $slot || ! $slot->starts_at->isFuture()
                || ! $slot->starts_at->addMinutes($skill->duration_minutes)->equalTo($slot->ends_at)
                || $slot->bookings()->where('status', '!=', BookingStatus::Cancelled)->exists()) {
                throw ValidationException::withMessages(['availability_id' => 'This teaching slot is no longer available. Choose another slot.']);
            }

            $busy = Booking::query()->forMembers([$learner->id, $tutorId])->blocking()->overlapping($slot->starts_at, $slot->ends_at);
            if ($busy->exists()) {
                throw ValidationException::withMessages(['availability_id' => 'This time overlaps a learning or teaching session for you or the tutor.']);
            }

            $wallet = $this->ledger->walletForReservation($learner->id, $skill->duration_minutes);
            $booking = Booking::forceCreate([
                'learner_id' => $learner->id,
                'tutor_id' => $tutorId,
                'skill_offering_id' => $skill->id,
                'availability_id' => $slot->id,
                'skill_title' => $skill->title,
                'starts_at' => $slot->starts_at,
                'ends_at' => $slot->ends_at,
                'duration_minutes' => $skill->duration_minutes,
                'status' => BookingStatus::Scheduled,
            ]);
            $booking->learningSession()->forceCreate([]);
            $this->ledger->reserve($booking, $wallet);

            return $booking;
        });
    }

    public function meeting(User $tutor, Booking $booking, ?string $url): void
    {
        $this->change($tutor, $booking, 'teach', function (Booking $locked, LearningSession $session) use ($url): void {
            if (! $locked->status->allowsMeeting() || ($url !== null && ! LearningSession::isSafeMeetingUrl($url))) {
                throw ValidationException::withMessages(['meeting_url' => 'Provide a valid HTTP or HTTPS link for a scheduled or ongoing session.']);
            }

            $session->forceFill(['meeting_url' => $url])->save();
        });
    }

    public function start(User $tutor, Booking $booking): void
    {
        $this->change($tutor, $booking, 'teach', function (Booking $locked, LearningSession $session): void {
            $now = now();
            if ($locked->status !== BookingStatus::Scheduled) {
                throw ValidationException::withMessages(['session' => 'Only a scheduled session can be started.']);
            }

            if ($now->lt($locked->starts_at)) {
                $conflict = Booking::query()->forMembers([$locked->learner_id, $locked->tutor_id])
                    ->whereKeyNot($locked->id)
                    ->where(fn (Builder $busy) => $busy->where('status', BookingStatus::InProgress)
                        ->orWhere(fn (Builder $scheduled) => $scheduled->blocking()->overlapping($now, $locked->starts_at)))
                    ->exists();
                if ($conflict) {
                    throw ValidationException::withMessages(['session' => 'You can start early once both participants are free until the scheduled start.']);
                }
            }

            $session->forceFill(['started_at' => $now])->save();
            $locked->forceFill(['status' => BookingStatus::InProgress])->save();
        });
    }

    public function end(User $tutor, Booking $booking): void
    {
        $this->change($tutor, $booking, 'teach', function (Booking $locked, LearningSession $session): void {
            $now = now();
            if ($locked->status !== BookingStatus::InProgress || ! $session->started_at || $now->lt($session->started_at)) {
                throw ValidationException::withMessages(['session' => 'Only an ongoing session can be ended.']);
            }

            $session->forceFill([
                'ended_at' => $now,
                'billed_minutes' => $session->billableMinutes($locked, $now),
            ])->save();
            $locked->forceFill(['status' => BookingStatus::AwaitingConfirmation])->save();
        });
    }

    public function confirm(User $learner, Booking $booking, int $rating, ?string $comment = null): void
    {
        $this->change($learner, $booking, 'confirm', function (Booking $locked, LearningSession $session) use ($rating, $comment): void {
            $now = now();
            if ($locked->status !== BookingStatus::AwaitingConfirmation || ! $session->started_at || ! $session->ended_at || $now->lt($session->ended_at)) {
                throw ValidationException::withMessages(['session' => 'The tutor must end the session before you can review it once.']);
            }
            if ($rating < 1 || $rating > 5) {
                throw ValidationException::withMessages(['rating' => 'Choose a rating from 1 to 5.']);
            }

            $billedMinutes = $session->billed_minutes ?? $session->billableMinutes($locked);
            $session->forceFill([
                'learner_rating' => $rating,
                'learner_comment' => $comment,
                'billed_minutes' => $billedMinutes,
                'confirmed_at' => $now,
            ])->save();
            $this->ledger->settle($locked, $billedMinutes);
            $locked->forceFill(['status' => BookingStatus::Completed])->save();
        });
    }

    public function cancel(User $participant, Booking $booking): void
    {
        $this->change($participant, $booking, 'cancel', function (Booking $locked) use ($participant): void {
            $now = now();
            if (! $locked->isCancellable($now)) {
                throw ValidationException::withMessages(['session' => 'Only a scheduled booking can be cancelled before its start time.']);
            }

            $this->ledger->refund($locked);
            $locked->forceFill(['status' => BookingStatus::Cancelled, 'cancelled_at' => $now, 'cancelled_by' => $participant->id])->save();
        }, lockSlot: true);
    }

    private function change(User $actor, Booking $booking, string $ability, Closure $change, bool $lockSlot = false): void
    {
        Gate::forUser($actor)->authorize($ability, $booking);

        $this->transaction(function () use ($actor, $booking, $ability, $change, $lockSlot): void {
            $this->lockParticipants($booking->learner_id, $booking->tutor_id);
            if ($lockSlot) {
                Availability::query()->lockForUpdate()->findOrFail($booking->availability_id);
            }

            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            Gate::forUser($actor)->authorize($ability, $locked);
            $session = $locked->learningSession()->lockForUpdate()->first();
            if (! $session) {
                throw ValidationException::withMessages(['session' => 'The session record is unavailable for this booking.']);
            }

            $change($locked, $session);
        });
    }

    private function lockParticipants(int $first, int $second): void
    {
        foreach ([min($first, $second), max($first, $second)] as $id) {
            User::query()->lockForUpdate()->findOrFail($id);
        }
    }

    private function transaction(Closure $work): mixed
    {
        try {
            return DB::transaction($work, 3);
        } catch (QueryException $exception) {
            report($exception);

            throw ValidationException::withMessages(['session' => 'The update could not be saved. Check the current session or slot and try again.']);
        }
    }
}
