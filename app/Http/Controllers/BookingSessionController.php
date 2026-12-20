<?php

namespace App\Http\Controllers;

use App\Http\Requests\Workspace\MeetingLinkRequest;
use App\Http\Requests\Workspace\ReviewSessionRequest;
use App\Models\Booking;
use App\Services\BookingWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BookingSessionController extends Controller
{
    public function __construct(private readonly BookingWorkflow $workflow) {}

    public function meeting(MeetingLinkRequest $request, Booking $booking): RedirectResponse
    {
        $this->workflow->meeting($request->user(), $booking, $request->validated('meeting_url'));

        return to_route('workspace.bookings.show', $booking)->with('status', 'The meeting link was updated.');
    }

    public function start(Request $request, Booking $booking): RedirectResponse
    {
        $this->workflow->start($request->user(), $booking);

        return to_route('workspace.bookings.show', $booking)->with('status', 'The session has started.');
    }

    public function end(Request $request, Booking $booking): RedirectResponse
    {
        $this->workflow->end($request->user(), $booking);

        return to_route('workspace.bookings.show', $booking)->with('status', 'The session ended. The learner can now review it to release the Time Credits.');
    }

    public function confirm(ReviewSessionRequest $request, Booking $booking): RedirectResponse
    {
        $this->workflow->confirm($request->user(), $booking, (int) $request->validated('rating'), $request->validated('comment'));

        return to_route('workspace.bookings.show', $booking)->with('status', 'Your review was saved and the session payment was settled.');
    }
}
