@php
    $session = $booking->learningSession;
    $status = $booking->status;
    $meeting = $status->allowsMeeting() ? $session?->meetingLink() : null;
    $billedMinutes = $booking->billedMinutes();
    $returnedMinutes = $billedMinutes === null ? null : $booking->duration_minutes - $billedMinutes;
    $completed = $status === \App\Enums\BookingStatus::Completed;
    $beforeStart = $booking->starts_at->isFuture();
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
                <div><dt>Booked duration</dt><dd>{{ $booking->duration_minutes }} minutes</dd></div>
                @if (($elapsedMinutes = $session?->elapsedMinutes()) !== null)
                    <div><dt>Actual duration</dt><dd>{{ \App\Support\TimeCredits::duration($elapsedMinutes) }}</dd></div>
                @endif
                <div><dt>Booked Time Credits</dt><dd>{{ \App\Support\TimeCredits::format($booking->duration_minutes) }}
                    @if (! $completed)
                        <span class="ws-note">{{ $status === \App\Enums\BookingStatus::Cancelled ? 'returned to learner' : 'reserved' }}</span>
                    @endif
                </dd></div>
                @if ($billedMinutes !== null)
                    <div><dt>{{ $completed ? 'Paid to tutor' : 'To be paid to tutor' }}</dt><dd>{{ \App\Support\TimeCredits::format($billedMinutes) }} Time Credits</dd></div>
                    @if ($returnedMinutes > 0)
                        <div><dt>{{ $completed ? 'Returned to learner' : 'To be returned to learner' }}</dt><dd>{{ \App\Support\TimeCredits::format($returnedMinutes) }} Time Credits</dd></div>
                    @endif
                @endif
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
                    @if ($teaching && $status === \App\Enums\BookingStatus::Scheduled && $beforeStart)
                        <x-workspace.confirm-booking-action id="start-session-early" title="Start session early"
                            :action="route('workspace.bookings.start', $booking)"
                            description="This marks the session in progress and closes cancellation. Time Credits start counting at the scheduled start time." />
                    @elseif ($teaching && $status === \App\Enums\BookingStatus::Scheduled)
                        <form method="post" action="{{ route('workspace.bookings.start', $booking) }}">
                            @csrf
                            <x-workspace.button type="submit">Start session</x-workspace.button>
                        </form>
                    @elseif ($teaching && $status === \App\Enums\BookingStatus::InProgress)
                        <x-workspace.confirm-booking-action id="end-session" :title="$booking->ends_at->isFuture() ? 'End session early' : 'End session'"
                            :action="route('workspace.bookings.end', $booking)"
                            description="The session ends now. Credits are based on billable minutes and stay reserved until the learner submits a review." />
                    @endif
                    @if ($booking->isCancellable())
                        <x-workspace.confirm-booking-action id="cancel-booking" title="Cancel booking" variant="danger"
                            :action="route('workspace.bookings.cancel', $booking)"
                            description="Cancelling returns the reserved Time Credits to the learner and makes the slot available again if it is still eligible." />
                    @endif
                </div>
                @if ($status === \App\Enums\BookingStatus::AwaitingConfirmation)
                    @if ($teaching)
                        <p class="ws-note">Time Credits will be settled when the learner submits a review.</p>
                    @else
                        <form class="ws-form ws-booking-actions" method="post" action="{{ route('workspace.bookings.confirm', $booking) }}">
                            @csrf
                            <x-workspace.select id="session-rating" name="rating" label="Session rating" required>
                                <option value="">Choose a rating</option>
                                @foreach (range(5, 1) as $rating)
                                    <option value="{{ $rating }}" @selected((string) \App\Support\FormInput::old('rating') === (string) $rating)>{{ $rating }} out of 5</option>
                                @endforeach
                            </x-workspace.select>
                            <x-workspace.textarea id="session-comment" name="comment" label="Comment (optional)" rows="4" maxlength="1000">{{ \App\Support\FormInput::old('comment') }}</x-workspace.textarea>
                            <div><x-workspace.button type="submit">Submit review and release credits</x-workspace.button></div>
                        </form>
                    @endif
                @endif
            @else
                <p class="ws-note">Session actions are unavailable because the session record is missing.</p>
            @endif
        </x-workspace.card>
    </div>

    @if ($completed && $session?->learner_rating !== null)
        <x-workspace.card title="Learner review">
            <p>{{ $session->learner_rating }} out of 5</p>
            @if ($session->learner_comment !== null)
                <p class="ws-long-copy">{{ $session->learner_comment }}</p>
            @endif
        </x-workspace.card>
    @endif

    <x-workspace.session-materials :booking="$booking" :materials="$materials" :availability="$materialAvailability" />
@endsection
