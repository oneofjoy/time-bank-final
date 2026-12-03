<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\LearningSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LearningSession> */
class LearningSessionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'meeting_url' => null,
        ];
    }
}
