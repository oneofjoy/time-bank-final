<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\CreditMovement;
use App\Models\Availability;
use App\Models\Booking;
use App\Models\CreditTransaction;
use App\Models\LearningSession;
use App\Models\SkillCategory;
use App\Models\SkillOffering;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\Wallet;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class TimeBankDemoSeeder extends Seeder
{
    private const MEMBERS = [
        ['name' => 'Ari Demo', 'username' => 'timebank_demo_ari', 'email' => 'ari@timebank.example.test'],
        ['name' => 'Nora Demo', 'username' => 'timebank_demo_nora', 'email' => 'nora@timebank.example.test'],
    ];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new LogicException('TimeBank demonstration data is available only in local and testing environments.');
        }

        DB::transaction(function (): void {
            if ($this->alreadySeeded()) {
                return;
            }

            $starter = config('timebank.starter_credit_minutes');
            if ($starter < 30) {
                throw new LogicException('The demonstration scenarios require at least 30 starter minutes.');
            }

            $this->call(SkillCategorySeeder::class);
            $reference = CarbonImmutable::now('UTC')->startOfDay()->addHours(10);
            $registeredAt = $reference->subDays(7);
            [$ari, $nora] = array_map(function (array $identity) use ($registeredAt, $starter): User {
                $timestamps = ['created_at' => $registeredAt, 'updated_at' => $registeredAt];
                $user = User::factory()->create($identity + $timestamps + ['email_verified_at' => $registeredAt]);
                UserProfile::factory()->for($user)->create(['bio' => 'Sample TimeBank member.'] + $timestamps);
                $wallet = Wallet::factory()->for($user)->create($timestamps);
                $this->record($wallet, CreditMovement::StarterGrant, $starter, 0, $registeredAt);
                $user->setRelation('wallet', $wallet);

                return $user;
            }, self::MEMBERS);

            $english = $this->offering($nora, 'languages', 'Everyday English demo', $reference->subDays(6));
            $web = $this->offering($ari, 'programming', 'Web Development Basics demo', $reference->subDays(6));

            $this->book($ari, $english, $reference->subDays(4), BookingStatus::Cancelled);
            $this->book($ari, $english, $reference->subDays(3), BookingStatus::Completed);
            $this->book($nora, $web, $reference->subDay(), BookingStatus::AwaitingConfirmation);
            $this->book($nora, $web, $reference->addDays(2), BookingStatus::Scheduled);
        });
    }

    private function alreadySeeded(): bool
    {
        $members = User::query()
            ->whereIn('email', array_column(self::MEMBERS, 'email'))
            ->orWhereIn('username', array_column(self::MEMBERS, 'username'))
            ->get();

        if ($members->isEmpty()) {
            return false;
        }

        foreach (self::MEMBERS as $identity) {
            $member = $members->firstWhere('email', $identity['email']);
            if ($member?->username !== $identity['username'] || ! $member->wallet?->transactions()
                ->where('type', CreditMovement::StarterGrant->value)->exists()) {
                throw new LogicException('The reserved demo identities conflict with existing records.');
            }
        }

        return true;
    }

    private function offering(User $tutor, string $slug, string $title, CarbonImmutable $publishedAt): SkillOffering
    {
        $category = SkillCategory::where('slug', $slug)->firstOrFail();

        return SkillOffering::factory()->for($tutor, 'tutor')->for($category, 'category')->create([
            'title' => $title,
            'description' => 'A 30-minute demonstration session.',
            'created_at' => $publishedAt,
            'updated_at' => $publishedAt,
        ])->setRelation('tutor', $tutor);
    }

    private function book(User $learner, SkillOffering $offering, CarbonImmutable $startsAt, BookingStatus $status): void
    {
        $tutor = $offering->tutor;
        $cost = $offering->duration_minutes;
        $bookedAt = $startsAt->subHours(4)->min(CarbonImmutable::now('UTC'));
        $cancelled = $status === BookingStatus::Cancelled;
        $taught = in_array($status, [BookingStatus::Completed, BookingStatus::AwaitingConfirmation], true);
        $completed = $status === BookingStatus::Completed;
        $endsAt = $startsAt->addMinutes($cost);
        $cancelledAt = $cancelled ? $startsAt->subHours(2) : null;
        $confirmedAt = $completed ? $endsAt->addMinutes(15) : null;
        $lastUpdatedAt = $cancelledAt ?? $confirmedAt ?? ($taught ? $endsAt : $bookedAt);

        $slot = Availability::factory()->for($tutor, 'tutor')->create([
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'created_at' => $bookedAt->subHour(),
            'updated_at' => $bookedAt->subHour(),
        ]);
        $booking = Booking::factory()->for($learner, 'learner')->for($offering)->for($slot)->create([
            'status' => $status,
            'cancelled_by' => $cancelled ? $learner->id : null,
            'cancelled_at' => $cancelledAt,
            'created_at' => $bookedAt,
            'updated_at' => $lastUpdatedAt,
        ]);
        $session = LearningSession::factory()->for($booking)->create([
            'meeting_url' => $cancelled ? null : 'https://meeting.example.test/timebank-demo',
            'started_at' => $taught ? $booking->starts_at : null,
            'ended_at' => $taught ? $booking->ends_at : null,
            'confirmed_at' => $confirmedAt,
            'created_at' => $bookedAt,
            'updated_at' => $lastUpdatedAt,
        ]);

        $this->record($learner->wallet, CreditMovement::Reserve, -$cost, $cost, $bookedAt, $booking);
        if ($cancelled) {
            $this->record($learner->wallet, CreditMovement::Refund, $cost, -$cost, $booking->cancelled_at, $booking);
        }
        if ($completed) {
            $this->record($learner->wallet, CreditMovement::SettlementDebit, 0, -$cost, $session->confirmed_at, $booking);
            $this->record($tutor->wallet, CreditMovement::SettlementCredit, $cost, 0, $session->confirmed_at, $booking);
        }
    }

    private function record(
        Wallet $wallet,
        CreditMovement $type,
        int $availableDelta,
        int $reservedDelta,
        CarbonImmutable $time,
        ?Booking $booking = null,
    ): void {
        CreditTransaction::forceCreate([
            'wallet_id' => $wallet->id,
            'booking_id' => $booking?->id,
            'type' => $type,
            'available_delta_minutes' => $availableDelta,
            'reserved_delta_minutes' => $reservedDelta,
            'created_at' => $time,
        ]);

        $wallet->forceFill([
            'available_minutes' => $wallet->available_minutes + $availableDelta,
            'reserved_minutes' => $wallet->reserved_minutes + $reservedDelta,
        ])->save();
    }
}
