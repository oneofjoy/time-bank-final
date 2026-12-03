<?php

use Database\Migrations\Support\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/Support/CheckedTable.php';

return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('wallets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained();
            $table->unsignedInteger('available_minutes')->default(0);
            $table->unsignedInteger('reserved_minutes')->default(0);
            $table->timestamps();
        }, [
            'wallets_valid_available' => 'available_minutes >= 0 and available_minutes = cast(available_minutes as signed integer)',
            'wallets_valid_reserved' => 'reserved_minutes >= 0 and reserved_minutes = cast(reserved_minutes as signed integer)',
        ]);

        CheckedTable::create('credit_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('wallet_id')->constrained();
            $table->foreignId('booking_id')->nullable()->constrained();
            $table->enum('type', ['starter_grant', 'reserve', 'settlement_debit', 'settlement_credit', 'refund']);
            $table->integer('available_delta_minutes');
            $table->integer('reserved_delta_minutes');
            $table->unsignedBigInteger('starter_wallet_id')->nullable()
                ->storedAs("case when type = 'starter_grant' then wallet_id end")->unique();
            $table->unsignedBigInteger('reservation_outcome_booking_id')->nullable()
                ->storedAs("case when type in ('settlement_debit', 'refund') then booking_id end")
                ->unique('credit_reservation_outcome_unique');
            $table->unsignedBigInteger('tutor_outcome_booking_id')->nullable()
                ->storedAs("case when type in ('settlement_credit', 'refund') then booking_id end")
                ->unique('credit_tutor_outcome_unique');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['booking_id', 'type']);
            $table->index(['wallet_id', 'created_at']);
        }, [
            'credit_transactions_booking_required' => "(type = 'starter_grant' and booking_id is null) or (type <> 'starter_grant' and booking_id is not null)",
            'credit_transactions_integer_deltas' => 'available_delta_minutes = cast(available_delta_minutes as signed integer) and reserved_delta_minutes = cast(reserved_delta_minutes as signed integer)',
            'credit_transactions_valid_deltas' => <<<'SQL'
                (type in ('starter_grant', 'settlement_credit') and available_delta_minutes > 0 and reserved_delta_minutes = 0)
                or (type = 'reserve' and available_delta_minutes < 0 and reserved_delta_minutes = -available_delta_minutes)
                or (type = 'refund' and available_delta_minutes > 0 and reserved_delta_minutes = -available_delta_minutes)
                or (type = 'settlement_debit' and available_delta_minutes = 0 and reserved_delta_minutes < 0)
                SQL,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_transactions');
        Schema::dropIfExists('wallets');
    }
};
