<?php

namespace Database\Factories;

use App\Models\Availability;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Availability> */
class AvailabilityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tutor_id' => User::factory(),
            'starts_at' => CarbonImmutable::now('UTC')->addDays(2)->startOfHour(),
            'ends_at' => fn (array $attributes): CarbonImmutable => CarbonImmutable::parse($attributes['starts_at'], 'UTC')->addMinutes(30),
        ];
    }
}
