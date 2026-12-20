<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\LearningSession;
use App\Support\LearningActivity;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    public function index(Request $request): View
    {
        $member = $request->user();
        $wallet = $member->wallet;
        $upcoming = Booking::query()
            ->forMembers([$member->id])
            ->where('status', BookingStatus::Scheduled)
            ->where('starts_at', '>=', now());
        $elapsed = LearningSession::elapsedMinutesSql($member->getConnection()->getDriverName());
        $learned = $member->learningBookings()->where('status', BookingStatus::Completed)
            ->leftJoin('learning_sessions', 'learning_sessions.booking_id', '=', 'bookings.id')
            ->selectRaw("COUNT(*) as sessions, SUM(COALESCE({$elapsed}, bookings.duration_minutes)) as minutes")->first();
        $taught = $member->teachingBookings()->where('status', BookingStatus::Completed)
            ->leftJoin('learning_sessions', 'learning_sessions.booking_id', '=', 'bookings.id')
            ->selectRaw("COUNT(*) as sessions, SUM(COALESCE({$elapsed}, bookings.duration_minutes)) as minutes")->first();
        $skills = $member->skillOfferings();

        return view('workspace.index', [
            'member' => $member,
            'wallet' => $wallet,
            'upcomingCount' => (clone $upcoming)->count(),
            'upcomingBookings' => $upcoming->orderBy('starts_at')->orderBy('id')->limit(4)->get(),
            'completedLearning' => (int) $learned->sessions,
            'completedTeaching' => (int) $taught->sessions,
            'learnedMinutes' => (int) $learned->minutes,
            'taughtMinutes' => (int) $taught->minutes,
            'learningActivity' => LearningActivity::forMember($member),
            'skillCount' => (clone $skills)->count(),
            'activeSkillCount' => $skills->where('is_active', true)->count(),
            'openSlotCount' => $member->availabilities()->open()->count(),
            'transactions' => $wallet?->transactions()->latest('created_at')->latest('id')->limit(4)->get() ?? collect(),
        ]);
    }
}
