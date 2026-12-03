<?php

namespace App\Enums;

enum CreditMovement: string
{
    case StarterGrant = 'starter_grant';
    case Reserve = 'reserve';
    case SettlementDebit = 'settlement_debit';
    case SettlementCredit = 'settlement_credit';
    case Refund = 'refund';

    public function label(): string
    {
        return match ($this) {
            self::StarterGrant => 'Starter Time Credit',
            self::Reserve => 'Credits reserved',
            self::SettlementDebit => 'Learning session payment',
            self::SettlementCredit => 'Teaching session credit',
            self::Refund => 'Credits returned',
        };
    }
}
