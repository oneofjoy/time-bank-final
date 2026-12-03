<?php

namespace Database\Factories;

use App\Enums\SkillLevel;
use App\Models\SkillCategory;
use App\Models\SkillOffering;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SkillOffering> */
class SkillOfferingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tutor_id' => User::factory(),
            'skill_category_id' => SkillCategory::factory(),
            'title' => fake()->words(3, true),
            'description' => fake()->paragraph(),
            'level' => SkillLevel::Beginner,
            'duration_minutes' => 30,
            'is_active' => true,
        ];
    }
}
