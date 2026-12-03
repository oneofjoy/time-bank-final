<?php

namespace App\Http\Controllers;

use App\Http\Requests\Workspace\SaveAvailabilityRequest;
use App\Models\Availability;
use App\Models\Booking;
use App\Services\TeachingAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AvailabilityController extends Controller
{
    public function index(Request $request): View
    {
        $member = $request->user();
        $slots = $member->availabilities()->withExists([
            'bookings', 'bookings as has_active_booking' => fn ($query) => $query->whereIn('status', Booking::blockingStatuses()),
        ])->orderByDesc('starts_at')->orderByDesc('id')->paginate(12);
        $openIds = $member->availabilities()->open()->whereKey($slots->getCollection()->modelKeys())->pluck('id')->all();

        return view('workspace.availability', [
            'slots' => $slots,
            'openIds' => $openIds,
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new Availability);
    }

    public function store(SaveAvailabilityRequest $request, TeachingAvailability $availability): RedirectResponse
    {
        $availability->save($request->user(), $request->validated());

        return to_route('workspace.availability')->with('status', 'Your teaching slot was added.');
    }

    public function edit(Request $request, Availability $slot): View
    {
        return $this->form($request, $slot->loadExists('bookings'));
    }

    public function update(SaveAvailabilityRequest $request, Availability $slot, TeachingAvailability $availability): RedirectResponse
    {
        $availability->save($request->user(), $request->validated(), $slot);

        return to_route('workspace.availability')->with('status', 'Your teaching slot was updated.');
    }

    public function destroy(Request $request, Availability $slot, TeachingAvailability $availability): RedirectResponse
    {
        $request->validate(['confirm' => ['accepted']]);
        $availability->delete($request->user(), $slot);

        return to_route('workspace.availability')->with('status', 'Your teaching slot was removed.');
    }

    private function form(Request $request, Availability $slot): View
    {
        return view('workspace.availability-form', [
            'slot' => $slot,
            'skills' => $request->user()->skillOfferings()->where('is_active', true)->orderBy('title')->get(),
            'timezone' => config('app.timezone'),
        ]);
    }
}
