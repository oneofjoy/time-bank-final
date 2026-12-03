@php
    $session = $booking->learningSession;
    $status = $booking->status;
    $meeting = $status->allowsMeeting() ? $session?->meetingLink() : null;
@endphp
@extends('layouts.workspace', ['title' => 'Session details', 'parent' => $teaching ? ['My Teaching', 'workspace.teaching'] : ['My Learning', 'workspace.learning']])

@section('content')
    <x-workspace.page-header :title="$booking->skill_title" :description="'Booking #'.$booking->id">
        <x-slot:actions><x-workspace.booking-status :status="$status" /></x-slot:actions>
    </x-workspace.page-header>

    <x-workspace.form-errors />
    <div class="ws-module-grid">
        <x-workspace.card title="Session details">
            <dl class="ws-data-grid ws-booking-facts">
                <div><dt>Scheduled start</dt><dd><x-workspace.booking-time :at="$booking->starts_at" /></dd></div>
                <div><dt>Scheduled end</dt><dd><x-workspace.booking-time :at="$booking->ends_at" /></dd></div>
                <div><dt>Tutor</dt><dd>{{ $booking->tutor->name }}</dd></div>
                <div><dt>Learner</dt><dd>{{ $booking->learner->name }}</dd></div>
                <div><dt>Duration</dt><dd>{{ $booking->duration_minutes }} minutes</dd></div>
                <div><dt>Time Credits</dt><dd>{{ \App\Support\TimeCredits::format($booking->duration_minutes) }}
                    <span class="ws-note">{{ match ($status) {
                        \App\Enums\BookingStatus::Completed => 'transferred to tutor',
                        \App\Enums\BookingStatus::Cancelled => 'returned to learner',
                        default => 'reserved',
                    } }}</span>
                </dd></div>
            </dl>
            @if (filled($booking->skillOffering?->description))
                <h3 class="ws-skill-title">Current skill description</h3>
                <p class="ws-long-copy">{{ $booking->skillOffering->description }}</p>
            @endif
        </x-workspace.card>

        <x-workspace.card title="Meeting and session progress">
            @if ($meeting)
                <a class="ws-text-link" href="{{ $meeting }}" target="_blank" rel="noopener noreferrer">Open meeting link (new tab) <x-workspace.icon name="arrow" /></a>
            @elseif ($status->allowsMeeting() && $session)
                <p class="ws-note">{{ $teaching ? 'Add an external meeting link to share it with the learner.' : 'The tutor hasn’t added a meeting link yet.' }}</p>
            @endif

            @if ($teaching && $status->allowsMeeting() && $session)
                <form class="ws-form ws-booking-actions" method="post" action="{{ route('workspace.bookings.meeting', $booking) }}">
                    @csrf
                    @method('PATCH')
                    <x-workspace.field id="meeting-url" name="meeting_url" type="url" label="Meeting link" :value="\App\Support\FormInput::old('meeting_url', $meeting)" maxlength="2048" />
                    <p class="ws-note">Use an HTTPS meeting link when available. Leave it blank to remove it.</p>
                    <div><x-workspace.button type="submit" variant="secondary">Save meeting link</x-workspace.button></div>
                </form>
            @endif

            @if ($session?->started_at || $session?->ended_at || $session?->confirmed_at || $booking->cancelled_at)
                <dl class="ws-session-log">
                    @if ($session?->started_at)<div><dt>Started</dt><dd><x-workspace.booking-time :at="$session->started_at" /></dd></div>@endif
                    @if ($session?->ended_at)<div><dt>Ended</dt><dd><x-workspace.booking-time :at="$session->ended_at" /></dd></div>@endif
                    @if ($session?->confirmed_at)<div><dt>Confirmed</dt><dd><x-workspace.booking-time :at="$session->confirmed_at" /></dd></div>@endif
                    @if ($booking->cancelled_at)<div><dt>Cancelled</dt><dd><x-workspace.booking-time :at="$booking->cancelled_at" /></dd></div>@endif
                </dl>
            @endif

            @if ($session)
                <div class="ws-action-row ws-booking-actions">
                    @if ($teaching && $status === \App\Enums\BookingStatus::Scheduled && $booking->starts_at->lte(now()))
                        <form method="post" action="{{ route('workspace.bookings.start', $booking) }}">
                            @csrf
                            <x-workspace.button type="submit">Start session</x-workspace.button>
                        </form>
                    @elseif ($teaching && $status === \App\Enums\BookingStatus::InProgress)
                        <x-workspace.confirm-booking-action id="end-session" title="End session" :action="route('workspace.bookings.end', $booking)"
                            description="The learner will be able to confirm completion after the session ends." />
                    @elseif (! $teaching && $status === \App\Enums\BookingStatus::AwaitingConfirmation)
                        <x-workspace.confirm-booking-action id="confirm-completion" title="Confirm completion" :action="route('workspace.bookings.confirm', $booking)"
                            description="Confirm that the lesson took place. This transfers the reserved Time Credits to your tutor." />
                    @endif
                    @if ($booking->isCancellable())
                        <x-workspace.confirm-booking-action id="cancel-booking" title="Cancel booking" variant="danger"
                            :action="route('workspace.bookings.cancel', $booking)"
                            description="Cancelling returns the reserved Time Credits to the learner and makes the slot available again if it is still eligible." />
                    @endif
                </div>
                @if ($teaching && $status === \App\Enums\BookingStatus::Scheduled && $booking->starts_at->isFuture())
                    <p class="ws-note">You can start this session at its scheduled start time.</p>
                @endif
                @if ($teaching && $status === \App\Enums\BookingStatus::AwaitingConfirmation)
                    <p class="ws-note">Time Credits will transfer when the learner confirms completion.</p>
                @endif
            @else
                <p class="ws-note">Session actions are unavailable because the session record is missing.</p>
            @endif
        </x-workspace.card>
    </div>

    <x-workspace.session-materials :booking="$booking" :materials="$materials" :availability="$materialAvailability" />
@endsection
