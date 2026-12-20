<?php

namespace App\Services\Admin;

use App\Enums\BookingStatus;
use App\Enums\CreditMovement;
use App\Models\Booking;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class IntegrityAudit
{
    public function totals(): array
    {
        $balances = DB::table('wallets')->selectRaw('SUM(available_minutes) AS available, SUM(reserved_minutes) AS reserved')->first();
        $amounts = DB::table('credit_transactions')
            ->whereIn('type', [CreditMovement::StarterGrant, CreditMovement::SettlementCredit, CreditMovement::Refund, CreditMovement::SettlementDebit])
            ->groupBy('type')->selectRaw('type, SUM(available_delta_minutes) AS total')->pluck('total', 'type');

        return [
            'Starter minutes issued' => (int) ($amounts[CreditMovement::StarterGrant->value] ?? 0),
            'Available minutes' => (int) $balances->available,
            'Reserved minutes' => (int) $balances->reserved,
            'Teaching minutes settled' => (int) ($amounts[CreditMovement::SettlementCredit->value] ?? 0),
            'Minutes returned to learners' => (int) ($amounts[CreditMovement::Refund->value] ?? 0) + (int) ($amounts[CreditMovement::SettlementDebit->value] ?? 0),
        ];
    }

    public function findings(): array
    {
        $checks = [
            'Negative wallets' => DB::table('wallets')->where('available_minutes', '<', 0)->orWhere('reserved_minutes', '<', 0)->select('id'),
            'Duplicate starter grants (wallet IDs)' => DB::table('credit_transactions')->where('type', CreditMovement::StarterGrant)
                ->groupBy('wallet_id')->havingRaw('COUNT(*) > 1')->select('wallet_id as id'),
            'Duplicate settlement entries (booking IDs)' => DB::table('credit_transactions')
                ->whereIn('type', [CreditMovement::SettlementDebit, CreditMovement::SettlementCredit])
                ->groupBy('booking_id', 'type')->havingRaw('COUNT(*) > 1')->select('booking_id as id')->distinct(),
            'Duplicate refunds (booking IDs)' => DB::table('credit_transactions')->where('type', CreditMovement::Refund)
                ->groupBy('booking_id')->havingRaw('COUNT(*) > 1')->select('booking_id as id'),
            'Conflicting refunds and settlements (booking IDs)' => $this->bookingMovements()->where('refunds', '>', 0)
                ->where(fn (Builder $query) => $query->where('debits', '>', 0)->orWhere('credits', '>', 0))
                ->select('booking_id as id'),
            'Booking ledger does not match lifecycle (booking IDs)' => $this->bookingStateMismatch(),
            'Outstanding reserves without an active booking (booking IDs)' => $this->bookingMovements()
                ->leftJoin('bookings', 'bookings.id', '=', 'movements.booking_id')->where('reserved_total', '>', 0)
                ->where(fn (Builder $query) => $query->whereNull('bookings.id')->orWhereNotIn('bookings.status', Booking::blockingStatuses()))
                ->select('movements.booking_id as id'),
            'Completed bookings missing a settlement (booking IDs)' => DB::table('bookings')->leftJoinSub($this->movementCounts(), 'movements', 'movements.booking_id', '=', 'bookings.id')
                ->where('bookings.status', BookingStatus::Completed)
                ->where(fn (Builder $query) => $query->whereNull('movements.booking_id')->orWhere('debits', '!=', 1)->orWhere('credits', '!=', 1))
                ->select('bookings.id'),
            'Wallet balances differ from ledger (wallet IDs)' => $this->walletMismatch(),
            'Movement has wrong owner or amount (transaction IDs)' => $this->invalidMovement(),
            'Missing or inconsistent learning sessions (booking IDs)' => $this->sessionMismatch(),
            'Material linkage is inconsistent (material IDs)' => DB::table('session_materials as m')
                ->leftJoin('learning_sessions as s', 'm.learning_session_id', '=', 's.id')
                ->leftJoin('bookings as b', 's.booking_id', '=', 'b.id')
                ->where(fn (Builder $query) => $query->whereNull('b.id')->orWhereColumn('m.uploaded_by', '!=', 'b.tutor_id'))
                ->select('m.id'),
        ];

        // A single statement gives all counts the same database snapshot.
        $counts = null;
        foreach ($checks as $label => $query) {
            $count = DB::query()->fromSub($query, 'ids')->selectRaw('? AS label, COUNT(*) AS total, MIN(id) AS example', [$label]);
            $counts = $counts === null ? $count : $counts->unionAll($count);
        }

        return $counts->get()->mapWithKeys(fn ($row) => [$row->label => ['count' => (int) $row->total, 'example' => $row->example]])->all();
    }

    private function movementCounts(): Builder
    {
        return DB::table('credit_transactions')->whereNotNull('booking_id')->groupBy('booking_id')
            ->selectRaw("booking_id, SUM(CASE WHEN type = 'reserve' THEN 1 ELSE 0 END) AS reserves,
                SUM(CASE WHEN type = 'refund' THEN 1 ELSE 0 END) AS refunds,
                SUM(CASE WHEN type = 'settlement_debit' THEN 1 ELSE 0 END) AS debits,
                SUM(CASE WHEN type = 'settlement_credit' THEN 1 ELSE 0 END) AS credits,
                SUM(reserved_delta_minutes) AS reserved_total");
    }

    private function bookingMovements(): Builder
    {
        return DB::query()->fromSub($this->movementCounts(), 'movements');
    }

    private function bookingStateMismatch(): Builder
    {
        return DB::table('bookings')->leftJoinSub($this->movementCounts(), 'movements', 'movements.booking_id', '=', 'bookings.id')
            ->whereRaw("COALESCE(reserves,0) <> 1 OR COALESCE(refunds,0) <> CASE WHEN bookings.status = 'cancelled' THEN 1 ELSE 0 END
                OR COALESCE(debits,0) <> CASE WHEN bookings.status = 'completed' THEN 1 ELSE 0 END
                OR COALESCE(credits,0) <> CASE WHEN bookings.status = 'completed' THEN 1 ELSE 0 END")
            ->select('bookings.id');
    }

    private function walletMismatch(): Builder
    {
        $movements = DB::table('credit_transactions')->groupBy('wallet_id')
            ->selectRaw('wallet_id, SUM(available_delta_minutes) AS available, SUM(reserved_delta_minutes) AS reserved');

        return DB::table('wallets')->leftJoinSub($movements, 'movements', 'movements.wallet_id', '=', 'wallets.id')
            ->whereRaw('wallets.available_minutes <> COALESCE(available, 0) OR wallets.reserved_minutes <> COALESCE(reserved, 0)')
            ->select('wallets.id');
    }

    private function invalidMovement(): Builder
    {
        return DB::table('credit_transactions as t')->leftJoin('wallets as w', 't.wallet_id', '=', 'w.id')
            ->leftJoin('bookings as b', 't.booking_id', '=', 'b.id')
            ->leftJoin('learning_sessions as s', 'b.id', '=', 's.booking_id')
            ->whereRaw("w.id IS NULL OR (t.type = 'starter_grant' AND (t.booking_id IS NOT NULL OR t.available_delta_minutes <= 0 OR t.reserved_delta_minutes <> 0))
                OR (t.type <> 'starter_grant' AND (b.id IS NULL OR
                   (t.type = 'reserve' AND (w.user_id <> b.learner_id OR t.available_delta_minutes <> -b.duration_minutes OR t.reserved_delta_minutes <> b.duration_minutes))
                OR (t.type = 'refund' AND (w.user_id <> b.learner_id OR t.available_delta_minutes <> b.duration_minutes OR t.reserved_delta_minutes <> -b.duration_minutes))
                OR (t.type = 'settlement_debit' AND (w.user_id <> b.learner_id OR t.available_delta_minutes <> b.duration_minutes - COALESCE(s.billed_minutes, b.duration_minutes) OR t.reserved_delta_minutes <> -b.duration_minutes))
                OR (t.type = 'settlement_credit' AND (w.user_id <> b.tutor_id OR t.available_delta_minutes <> COALESCE(s.billed_minutes, b.duration_minutes) OR t.reserved_delta_minutes <> 0))))")
            ->select('t.id');
    }

    private function sessionMismatch(): Builder
    {
        return DB::table('bookings as b')->leftJoin('learning_sessions as s', 's.booking_id', '=', 'b.id')
            ->whereRaw("s.id IS NULL
                OR (b.status IN ('scheduled','cancelled') AND (s.started_at IS NOT NULL OR s.ended_at IS NOT NULL OR s.confirmed_at IS NOT NULL))
                OR (b.status = 'in_progress' AND (s.started_at IS NULL OR s.ended_at IS NOT NULL OR s.confirmed_at IS NOT NULL))
                OR (b.status = 'awaiting_confirmation' AND (s.started_at IS NULL OR s.ended_at IS NULL OR s.confirmed_at IS NOT NULL))
                OR (b.status = 'completed' AND (s.started_at IS NULL OR s.ended_at IS NULL OR s.confirmed_at IS NULL))
                OR (s.billed_minutes IS NOT NULL AND (s.ended_at IS NULL OR s.billed_minutes < 0 OR s.billed_minutes > b.duration_minutes))
                OR (s.learner_rating IS NOT NULL AND (b.status <> 'completed' OR s.billed_minutes IS NULL OR s.learner_rating NOT BETWEEN 1 AND 5))
                OR (b.status = 'completed' AND s.billed_minutes IS NOT NULL AND s.learner_rating IS NULL)
                OR (s.learner_comment IS NOT NULL AND s.learner_rating IS NULL)")
            ->select('b.id');
    }
}
