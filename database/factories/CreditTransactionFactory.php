<?php

namespace Database\Factories;

use App\Enums\CreditMovement;
use App\Models\CreditTransaction;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CreditTransaction> */
class CreditTransactionFactory extends Factory
{
    public function definition(): array
    {
        $minutes = config('timebank.starter_credit_minutes');

        return [
            'wallet_id' => Wallet::factory()->state(['available_minutes' => $minutes]),
            'booking_id' => null,
            'type' => CreditMovement::StarterGrant,
            'available_delta_minutes' => $minutes,
            'reserved_delta_minutes' => 0,
        ];
    }
}
