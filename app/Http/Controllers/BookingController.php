<?php

namespace App\Http\Controllers;

use App\Http\Requests\Workspace\StoreBookingRequest;
use App\Models\Availability;
use App\Models\Booking;
use App\Models\SkillOffering;
use App\Services\BookingWorkflow;
use App\Services\SessionMaterialService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function review(Request $request, SkillOffering $skill, Availability $slot): View|RedirectResponse
    {
        abort_unless($skill->is_active && $skill->tutor_id !== $request->user()->id, 404);
        $eligible = $skill->tutor->availabilities()->open()->forDuration($skill->duration_minutes)->find($slot->id);
        if (! $eligible) {
            return to_route('workspace.explore.show', $skill)
                ->withErrors(['availability_id' => 'This teaching slot is no longer available. Choose another slot.']);
        }

        return view('workspace.booking-review', [
            'skill' => $skill,
            'slot' => $eligible,
            'wallet' => $request->user()->wallet,
        ]);
    }

    public function store(StoreBookingRequest $request, BookingWorkflow $workflow): RedirectResponse
    {
        $booking = $workflow->book($request->user(), (int) $request->validated('skill_id'), (int) $request->validated('availability_id'));

        return to_route('workspace.bookings.show', $booking)
            ->with('status', 'Your session is booked. The Time Credits are reserved.');
    }

    public function show(Request $request, Booking $booking, SessionMaterialService $files): Response
    {
        $booking->load(['learner:id,name', 'tutor:id,name', 'learningSession', 'skillOffering:id,description,is_active']);
        $member = $request->user();
        $materials = $member->can('viewMaterials', $booking)
            ? $booking->learningSession?->materials()->with('uploadedBy:id,name')->latest('created_at')->latest('id')
                ->paginate(12, pageName: 'materials_page')->fragment('learning-materials')
            : null;

        return response()->view('workspace.booking-show', [
            'booking' => $booking,
            'teaching' => $booking->tutor_id === $member->id,
            'materials' => $materials,
            'materialAvailability' => $materials?->getCollection()->mapWithKeys(fn ($material) => [$material->id => $files->exists($material)]),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function cancel(Request $request, Booking $booking, BookingWorkflow $workflow): RedirectResponse
    {
        $workflow->cancel($request->user(), $booking);

        return to_route('workspace.bookings.show', $booking)
            ->with('status', 'The booking was cancelled and the learner’s reserved Time Credits were returned.');
    }
}
