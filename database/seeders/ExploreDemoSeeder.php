<?php

namespace Database\Seeders;

use App\Enums\SkillLevel;
use App\Models\SkillCategory;
use App\Models\SkillOffering;
use App\Models\User;
use App\Services\TeachingAvailability;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class ExploreDemoSeeder extends Seeder
{
    private const SKILLS = [
        'ari' => [
            ['design', 'Figma for Beginners', SkillLevel::Beginner, 60, 'Build a simple mobile screen using frames, auto layout, and reusable components.'],
            ['programming', 'HTML & CSS for Beginners', SkillLevel::Beginner, 90, 'Create a responsive landing page with semantic HTML, Flexbox, and CSS Grid.'],
            ['programming', 'JavaScript Basics', SkillLevel::Intermediate, 120, 'Practice events and DOM updates by building a small interactive quiz.'],
        ],
        'nora' => [
            ['languages', 'English Conversation Practice', SkillLevel::Beginner, 30, 'Practice introductions, everyday questions, and short conversations with guided feedback.'],
            ['languages', 'English for Job Interviews', SkillLevel::Intermediate, 60, 'Rehearse common interview questions and practice structuring answers around your experience.'],
            ['design', 'Canva for Presentations', SkillLevel::Beginner, 90, 'Design a short slide deck with consistent typography, spacing, and a clear visual hierarchy.'],
        ],
    ];

    public function run(TeachingAvailability $availability): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new LogicException('Explore demo data is available only in local and testing environments.');
        }

        DB::transaction(function () use ($availability): void {
            $this->call(SkillCategorySeeder::class);
            $categories = SkillCategory::query()->pluck('id', 'slug');
            $start = CarbonImmutable::today(config('timebank.timezone'))->addDays(2)->setHour(9);

            foreach (self::SKILLS as $name => $offerings) {
                $tutor = User::query()->where('username', 'timebank_demo_'.$name)
                    ->where('email', $name.'@timebank.example.test')->lockForUpdate()->first();
                if ($tutor === null) {
                    throw new LogicException('Run TimeBankDemoSeeder to create the demo tutors first.');
                }

                foreach ($offerings as $day => [$category, $title, $level, $duration, $description]) {
                    $skill = $tutor->skillOfferings()->firstOrCreate(['title' => $title], [
                        'skill_category_id' => $categories[$category],
                        'level' => $level,
                        'duration_minutes' => $duration,
                        'description' => $description,
                        'is_active' => true,
                    ]);

                    if ($skill->is_active && ! $tutor->availabilities()->open()->forDuration($skill->duration_minutes)->exists()) {
                        $this->addSlot($availability, $tutor, $skill, $start->addDays($day));
                    }
                }
            }
        }, 3);
    }

    private function addSlot(TeachingAvailability $availability, User $tutor, SkillOffering $skill, CarbonImmutable $start): void
    {
        for ($day = 0; $day < 14; $day++) {
            $candidate = $start->addDays($day);

            try {
                $availability->save($tutor, [
                    'skill_id' => $skill->id,
                    'starts_at' => $candidate->format('Y-m-d\TH:i'),
                    'ends_at' => $candidate->addMinutes($skill->duration_minutes)->format('Y-m-d\TH:i'),
                ]);

                return;
            } catch (ValidationException $exception) {
                if (! isset($exception->errors()['starts_at'])) {
                    throw $exception;
                }
            }
        }

        throw new LogicException('Could not find an open slot for a demo offering.');
    }
}
