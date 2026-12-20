<?php

namespace App\Services;

use App\Enums\CreditMovement;
use App\Models\Booking;
use App\Models\CreditTransaction;
use App\Models\Wallet;
use Illuminate\Validation\ValidationException;

class CreditLedger
{
    public function walletForReservation(int $memberId, int $minutes): Wallet
    {
        $wallet = $this->lockWallets([$memberId])[$memberId];
        if ($wallet->available_minutes < $minutes) {
            throw ValidationException::withMessages(['credits' => 'You do not have enough available Time Credits to book this session.']);
        }

        return $wallet;
    }

    public function reserve(Booking $booking, Wallet $learner): void
    {
        $this->record($learner, $booking, CreditMovement::Reserve, -$booking->duration_minutes, $booking->duration_minutes);
    }

    public function refund(Booking $booking): void
    {
        $learner = $this->lockWallets([$booking->learner_id])[$booking->learner_id];
        $this->verifyReservation($booking, $learner);

        $this->record($learner, $booking, CreditMovement::Refund, $booking->duration_minutes, -$booking->duration_minutes);
    }

    public function settle(Booking $booking, int $billedMinutes): void
    {
        if ($billedMinutes < 0 || $billedMinutes > $booking->duration_minutes) {
            throw ValidationException::withMessages(['credits' => 'The session payment exceeds its allowed credit reservation.']);
        }

        $wallets = $this->lockWallets([$booking->learner_id, $booking->tutor_id]);
        $learner = $wallets[$booking->learner_id];
        $tutor = $wallets[$booking->tutor_id];
        $this->verifyReservation($booking, $learner);

        $this->record($learner, $booking, CreditMovement::SettlementDebit, $booking->duration_minutes - $billedMinutes, -$booking->duration_minutes);
        $this->record($tutor, $booking, CreditMovement::SettlementCredit, $billedMinutes, 0);
    }

    /** @return array<int, Wallet> */
    private function lockWallets(array $memberIds): array
    {
        // BookingWorkflow already holds the participant locks.
        $ids = Wallet::query()->whereIn('user_id', $memberIds)->orderBy('id')->pluck('id');
        if ($ids->count() !== count($memberIds)) {
            throw ValidationException::withMessages(['credits' => 'A Time Wallet is unavailable for this booking.']);
        }

        $wallets = [];
        foreach ($ids as $id) {
            $wallet = Wallet::query()->lockForUpdate()->findOrFail($id);
            $wallets[$wallet->user_id] = $wallet;
        }

        return $wallets;
    }

    private function verifyReservation(Booking $booking, Wallet $learner): void
    {
        $movements = $booking->creditTransactions()->get();
        $reservation = $movements->first(fn (CreditTransaction $entry) => $entry->type === CreditMovement::Reserve);
        if (! $reservation || $movements->count() !== 1 || $reservation->wallet_id !== $learner->id
            || $reservation->available_delta_minutes !== -$booking->duration_minutes
            || $reservation->reserved_delta_minutes !== $booking->duration_minutes) {
            throw ValidationException::withMessages(['credits' => 'The original credit reservation is no longer valid.']);
        }
    }

    private function record(Wallet $wallet, Booking $booking, CreditMovement $type, int $availableDelta, int $reservedDelta): void
    {
        $available = $wallet->available_minutes + $availableDelta;
        $reserved = $wallet->reserved_minutes + $reservedDelta;

        if ($available < 0) {
            throw ValidationException::withMessages(['credits' => 'You do not have enough available Time Credits to book this session.']);
        }
        if ($reserved < 0) {
            throw ValidationException::withMessages(['credits' => 'The wallet does not have enough reserved Time Credits for this session.']);
        }

        CreditTransaction::forceCreate([
            'wallet_id' => $wallet->id,
            'booking_id' => $booking->id,
            'type' => $type,
            'available_delta_minutes' => $availableDelta,
            'reserved_delta_minutes' => $reservedDelta,
        ]);
        $wallet->forceFill(['available_minutes' => $available, 'reserved_minutes' => $reserved])->save();
    }
}
