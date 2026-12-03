<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Booking;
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
        $learned = $member->learningBookings()->where('status', BookingStatus::Completed)
            ->selectRaw('COUNT(*) as sessions, SUM(duration_minutes) as minutes')->first();
        $taught = $member->teachingBookings()->where('status', BookingStatus::Completed)
            ->selectRaw('COUNT(*) as sessions, SUM(duration_minutes) as minutes')->first();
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
