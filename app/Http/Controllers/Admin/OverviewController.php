<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountRole;
use App\Enums\BookingStatus;
use App\Enums\CreditMovement;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\CreditTransaction;
use App\Models\LearningSession;
use App\Models\SessionMaterial;
use App\Models\SkillCategory;
use App\Models\SkillOffering;
use App\Models\User;
use App\Models\Wallet;
use App\Support\TimeCredits;
use Illuminate\View\View;

class OverviewController extends Controller
{
    public function __invoke(): View
    {
        $query = Booking::query()->leftJoin('learning_sessions', 'learning_sessions.booking_id', '=', 'bookings.id');
        $elapsed = LearningSession::elapsedMinutesSql($query->getModel()->getConnection()->getDriverName());
        $bookings = $query->selectRaw(
            'COUNT(*) AS total, SUM(CASE WHEN status = ? AND starts_at >= ? THEN 1 ELSE 0 END) AS upcoming,
             SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS completed,
             SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS cancelled,
             SUM(CASE WHEN status = ? THEN COALESCE('.$elapsed.', bookings.duration_minutes) ELSE 0 END) AS completed_minutes',
            [BookingStatus::Scheduled->value, now(), BookingStatus::Completed->value, BookingStatus::Cancelled->value, BookingStatus::Completed->value]
        )->first();
        $wallet = Wallet::query()->selectRaw('SUM(available_minutes) AS available, SUM(reserved_minutes) AS reserved')->first();
        $skills = SkillOffering::query()->selectRaw('COUNT(*) AS total, SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active')->first();

        return view('admin.overview', [
            'metrics' => [
                'Registered members' => User::query()->where('role', AccountRole::Member)->count(),
                'Skill categories' => SkillCategory::query()->count(),
                'Skill offerings' => (int) $skills->total,
                'Active offerings' => (int) $skills->active,
                'Bookings' => (int) $bookings->total,
                'Upcoming sessions' => (int) $bookings->upcoming,
                'Completed sessions' => (int) $bookings->completed,
                'Cancelled sessions' => (int) $bookings->cancelled,
                'Completed session time' => TimeCredits::duration((int) $bookings->completed_minutes),
                'Starter credits issued' => TimeCredits::format((int) CreditTransaction::query()->where('type', CreditMovement::StarterGrant)->sum('available_delta_minutes')),
                'Available credits' => TimeCredits::format((int) $wallet->available),
                'Reserved credits' => TimeCredits::format((int) $wallet->reserved),
                'Material metadata' => number_format((int) SessionMaterial::query()->sum('size_bytes')).' B',
            ],
            'recent' => Booking::query()->latest('id')->limit(5)->get(['id', 'skill_title', 'status', 'created_at']),
        ]);
    }
}
