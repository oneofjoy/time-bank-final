<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class LearningActivity
{
    public static function forMember(User $member): array
    {
        $today = CarbonImmutable::now(config('timebank.timezone'))->startOfDay();
        $start = $today->subDays(364);
        $bookings = $member->learningBookings();
        $localDate = $bookings->getModel()->getConnection()->getDriverName() === 'sqlite'
            ? "DATE(starts_at, '+7 hours')"
            : 'DATE(DATE_ADD(starts_at, INTERVAL 7 HOUR))';
        $counts = $bookings
            ->where('status', BookingStatus::Completed)
            ->where('starts_at', '>=', $start->utc())
            ->where('starts_at', '<', $today->addDay()->utc())
            ->selectRaw($localDate.' AS activity_date, COUNT(*) AS sessions')
            ->groupBy('activity_date')
            ->pluck('sessions', 'activity_date');

        $weeks = [];
        $month = null;
        $currentStreak = 0;
        $longestStreak = 0;
        for ($day = $start->startOfWeek(CarbonInterface::MONDAY); $day <= $today; $day = $day->addDay()) {
            if ($day->dayOfWeekIso === 1) {
                $weeks[] = ['month' => null, 'days' => []];
            }
            $week = array_key_last($weeks);
            if ($day < $start) {
                $weeks[$week]['days'][] = null;

                continue;
            }
            if ($day->month !== $month) {
                $weeks[$week]['month'] = $day->format('M');
                $month = $day->month;
            }

            $date = $day->toDateString();
            $count = (int) ($counts[$date] ?? 0);
            $currentStreak = $count > 0 ? $currentStreak + 1 : 0;
            $longestStreak = max($currentStreak, $longestStreak);
            $weeks[$week]['days'][] = ['date' => $date, 'label' => $day->format('D, d M Y'), 'count' => $count];
        }

        return [
            'weeks' => $weeks,
            'total' => (int) $counts->sum(),
            'activeDays' => $counts->count(),
            'longestStreak' => $longestStreak,
            'start' => $start,
            'today' => $today,
        ];
    }
}
