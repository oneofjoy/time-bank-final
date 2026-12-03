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
        $today = CarbonImmutable::now()->startOfDay();
        $start = $today->subDays(364);
        $counts = $member->learningBookings()
            ->where('status', BookingStatus::Completed)
            ->where('starts_at', '>=', $start)
            ->where('starts_at', '<', $today->addDay())
            ->selectRaw('DATE(starts_at) AS activity_date, COUNT(*) AS sessions')
            ->groupByRaw('DATE(starts_at)')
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
