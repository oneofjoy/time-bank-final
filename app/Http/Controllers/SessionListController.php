<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Http\Requests\Workspace\ScheduleRequest;
use App\Http\Requests\Workspace\SessionListRequest;
use App\Models\Booking;
use App\Support\WorkspaceTime;
use Illuminate\View\View;

class SessionListController extends Controller
{
    public function learning(SessionListRequest $request): View
    {
        return $this->listing($request, false);
    }

    public function teaching(SessionListRequest $request): View
    {
        return $this->listing($request, true);
    }

    public function schedule(ScheduleRequest $request): View
    {
        $filters = $request->validated();
        $member = $request->user();
        $query = match ($filters['role'] ?? null) {
            'learning' => $member->learningBookings()->getQuery(),
            'teaching' => $member->teachingBookings()->getQuery(),
            default => Booking::query()->forMembers([$member->id]),
        };
        $query->where('status', '!=', BookingStatus::Cancelled);

        if (filled($filters['from'] ?? null)) {
            $query->where('starts_at', '>=', WorkspaceTime::utcDayStart($filters['from']));
        }
        if (filled($filters['to'] ?? null)) {
            $query->where('starts_at', '<', WorkspaceTime::utcDayStart($filters['to'])->addDay());
        }
        if (blank($filters['from'] ?? null) && blank($filters['to'] ?? null)) {
            $query->blocking()->where('starts_at', '>=', WorkspaceTime::local(now())->startOfDay()->utc());
        }

        return view('workspace.schedule', [
            'filters' => $filters,
            'bookings' => $query->with(['learner:id,name', 'tutor:id,name'])->orderBy('starts_at')->orderBy('id')
                ->paginate(12)->appends($filters),
        ]);
    }

    private function listing(SessionListRequest $request, bool $teaching): View
    {
        $member = $request->user();
        $status = $request->validated('status');
        $query = $teaching ? $member->teachingBookings() : $member->learningBookings();
        if ($status) {
            $query->where('status', $status);
        }
        if ($status === BookingStatus::Scheduled->value) {
            $query->orderBy('starts_at')->orderBy('id');
        } else {
            $query->latest('starts_at')->latest('id');
        }

        return view($teaching ? 'workspace.teaching' : 'workspace.learning', [
            'bookings' => $query->with(['learner:id,name', 'tutor:id,name'])->paginate(12)->appends($request->validated()),
            'status' => $status,
        ]);
    }
}
