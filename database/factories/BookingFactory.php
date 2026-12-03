<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Availability;
use App\Models\Booking;
use App\Models\SkillOffering;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Booking> */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'learner_id' => User::factory(),
            'skill_offering_id' => SkillOffering::factory(),
            'tutor_id' => fn (array $attributes): int => SkillOffering::findOrFail($attributes['skill_offering_id'])->tutor_id,
            'skill_title' => fn (array $attributes): string => SkillOffering::findOrFail($attributes['skill_offering_id'])->title,
            'duration_minutes' => fn (array $attributes): int => SkillOffering::findOrFail($attributes['skill_offering_id'])->duration_minutes,
            'availability_id' => function (array $attributes): int {
                $start = CarbonImmutable::now('UTC')->addDays(2)->startOfHour();

                return Availability::factory()->create([
                    'tutor_id' => $attributes['tutor_id'],
                    'starts_at' => $start,
                    'ends_at' => $start->addMinutes($attributes['duration_minutes']),
                ])->id;
            },
            'starts_at' => fn (array $attributes): CarbonImmutable => Availability::findOrFail($attributes['availability_id'])->starts_at,
            'ends_at' => fn (array $attributes): CarbonImmutable => Availability::findOrFail($attributes['availability_id'])->ends_at,
            'status' => BookingStatus::Scheduled,
        ];
    }
}
