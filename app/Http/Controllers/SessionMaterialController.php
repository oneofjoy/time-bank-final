<?php

namespace App\Http\Controllers;

use App\Http\Requests\Workspace\SaveSessionMaterialRequest;
use App\Models\Booking;
use App\Services\SessionMaterialService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SessionMaterialController extends Controller
{
    public function __construct(private readonly SessionMaterialService $materials) {}

    public function store(SaveSessionMaterialRequest $request, Booking $booking): RedirectResponse
    {
        $this->materials->save($request->user(), $booking, $request->file('material_file'));

        return $this->feedback($booking, 'Learning material uploaded.');
    }

    public function download(Request $request, Booking $booking, string $material): StreamedResponse
    {
        return $this->materials->download($request->user(), $booking, $material);
    }

    public function update(SaveSessionMaterialRequest $request, Booking $booking, string $material): RedirectResponse
    {
        $this->materials->save($request->user(), $booking, $request->file('material_file'), $material);

        return $this->feedback($booking, 'Learning material replaced.');
    }

    public function destroy(Request $request, Booking $booking, string $material): RedirectResponse
    {
        $request->validateWithBag('materials', ['confirm' => ['accepted']]);
        $this->materials->delete($request->user(), $booking, $material);

        return $this->feedback($booking, 'Learning material deleted.');
    }

    private function feedback(Booking $booking, string $message): RedirectResponse
    {
        return redirect(route('workspace.bookings.show', $booking).'#learning-materials')->with('status', $message);
    }
}
