<?php

namespace Database\Seeders;

use App\Enums\AccountRole;
use App\Enums\CreditMovement;
use App\Models\SkillCategory;
use App\Models\SkillOffering;
use App\Models\User;
use App\Services\BookingWorkflow;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use LogicException;

class LearningActivityDemoSeeder extends Seeder
{
    public const LEARNER = 'skyline_demo';

    private const PARTNER = 'skyline_demo_partner';

    private const LESSONS_BY_DAY = [
        351 => 1, 306 => 2, 274 => 1, 238 => 3, 199 => 1, 170 => 4,
        138 => 2, 106 => 1, 78 => 3, 49 => 2, 27 => 1,
        7 => 1, 6 => 2, 5 => 3, 4 => 5, 3 => 2, 2 => 6, 1 => 2,
    ];

    public function run(BookingWorkflow $workflow): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new LogicException('Learning activity demo data is available only in local and testing environments.');
        }

        $previousTime = Date::getTestNow();
        $today = CarbonImmutable::now()->startOfDay();

        try {
            DB::transaction(function () use ($workflow, $today): void {
                if ($this->alreadySeeded()) {
                    return;
                }

                $password = getenv('TIMEBANK_ACTIVITY_DEMO_PASSWORD');
                if (! is_string($password) || mb_strlen($password) < 16 || strlen($password) > 72) {
                    throw new LogicException('Set TIMEBANK_ACTIVITY_DEMO_PASSWORD to a private test password of 16–72 characters (at most 72 bytes).');
                }

                Date::setTestNow($today->subDays(360));
                $this->call(SkillCategorySeeder::class);
                $learner = $this->member(self::LEARNER, 'Skyline Demo', $password);
                $partner = $this->member(self::PARTNER, 'Skyline Practice Partner', Str::random(32));
                $design = $this->offering($partner, 'design', 'Sketchbook Practice');
                $english = $this->offering($learner, 'languages', 'Conversational English Practice');

                foreach (self::LESSONS_BY_DAY as $offset => $count) {
                    $start = $today->subDays($offset)->setHour(8);
                    for ($lesson = 0; $lesson < $count; $lesson++) {
                        $this->completeLesson($workflow, $learner, $design, $start);
                        // The partner books a lesson in return so the seeded credits support the full history.
                        $this->completeLesson($workflow, $partner, $english, $start->addMinutes(45));
                        $start = $start->addMinutes(90);
                    }
                }
            });
        } finally {
            Date::setTestNow($previousTime);
        }
    }

    private function alreadySeeded(): bool
    {
        $members = User::query()->whereIn('username', [self::LEARNER, self::PARTNER])
            ->orWhereIn('email', [$this->email(self::LEARNER), $this->email(self::PARTNER)])
            ->get()->keyBy('username');

        if ($members->isEmpty()) {
            return false;
        }

        foreach ([self::LEARNER, self::PARTNER] as $username) {
            $member = $members->get($username);
            if ($member?->email !== $this->email($username) || $member?->role !== AccountRole::Member
                || ! $member->learningBookings()->exists()) {
                throw new LogicException('A reserved skyline demo identity is already in use.');
            }
        }

        return true;
    }

    private function member(string $username, string $name, string $password): User
    {
        $starterMinutes = config('timebank.starter_credit_minutes');
        if ($starterMinutes < 30) {
            throw new LogicException('The skyline demo requires at least 30 configured starter minutes.');
        }

        $member = User::create([
            'username' => $username, 'name' => $name, 'email' => $this->email($username),
            'password' => Hash::make($password),
        ]);
        $member->profile()->create(['bio' => 'Sample account for the Learning Activity skyline.']);
        $wallet = $member->wallet()->forceCreate(['available_minutes' => $starterMinutes]);
        $wallet->transactions()->forceCreate([
            'type' => CreditMovement::StarterGrant, 'available_delta_minutes' => $starterMinutes, 'reserved_delta_minutes' => 0,
        ]);

        return $member;
    }

    private function email(string $username): string
    {
        return $username.'@timebank.example.test';
    }

    private function offering(User $tutor, string $category, string $title): SkillOffering
    {
        return $tutor->skillOfferings()->create([
            'skill_category_id' => SkillCategory::where('slug', $category)->firstOrFail()->id,
            'title' => $title, 'description' => 'Practice and feedback in a 30-minute demo session.',
            'level' => 'beginner', 'duration_minutes' => 30, 'is_active' => true,
        ])->setRelation('tutor', $tutor);
    }

    private function completeLesson(BookingWorkflow $workflow, User $learner, SkillOffering $offering, CarbonImmutable $start): void
    {
        $tutor = $offering->tutor;
        $end = $start->addMinutes($offering->duration_minutes);

        Date::setTestNow($start->subMinutes(10));
        $slot = $tutor->availabilities()->create(['starts_at' => $start, 'ends_at' => $end]);
        $booking = $workflow->book($learner, $offering->id, $slot->id);
        Date::setTestNow($start);
        $workflow->start($tutor, $booking);
        Date::setTestNow($end);
        $workflow->end($tutor, $booking);
        $workflow->confirm($learner, $booking, 5);
    }
}
