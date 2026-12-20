<?php

use Database\Migrations\Support\ReplaceTableCheck;
use Illuminate\Database\Migrations\Migration;

require_once __DIR__.'/Support/ReplaceTableCheck.php';

return new class extends Migration
{
    public $withinTransaction = false;

    private const ORIGINAL = <<<'SQL'
        (type in ('starter_grant', 'settlement_credit') and available_delta_minutes > 0 and reserved_delta_minutes = 0)
        or (type = 'reserve' and available_delta_minutes < 0 and reserved_delta_minutes = -available_delta_minutes)
        or (type = 'refund' and available_delta_minutes > 0 and reserved_delta_minutes = -available_delta_minutes)
        or (type = 'settlement_debit' and available_delta_minutes = 0 and reserved_delta_minutes < 0)
        SQL;

    private const PARTIAL = <<<'SQL'
        (type = 'starter_grant' and available_delta_minutes > 0 and reserved_delta_minutes = 0)
        or (type = 'settlement_credit' and available_delta_minutes >= 0 and reserved_delta_minutes = 0)
        or (type = 'reserve' and available_delta_minutes < 0 and reserved_delta_minutes = -available_delta_minutes)
        or (type = 'refund' and available_delta_minutes > 0 and reserved_delta_minutes = -available_delta_minutes)
        or (type = 'settlement_debit' and reserved_delta_minutes < 0 and available_delta_minutes between 0 and -reserved_delta_minutes)
        SQL;

    public function up(): void
    {
        ReplaceTableCheck::run('credit_transactions', 'credit_transactions_valid_deltas', self::ORIGINAL, 'credit_transactions_flexible_deltas', self::PARTIAL);
    }

    public function down(): void
    {
        ReplaceTableCheck::run('credit_transactions', 'credit_transactions_flexible_deltas', self::PARTIAL, 'credit_transactions_valid_deltas', self::ORIGINAL);
    }
};
