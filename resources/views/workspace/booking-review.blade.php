@extends('layouts.workspace', ['title' => 'Review booking', 'parent' => ['Explore Skills', 'workspace.explore']])

@section('content')
    <x-workspace.page-header title="Review booking" :description="$skill->title.' with '.$skill->tutor->name" />
    <x-workspace.card title="Session and Time Credits">
        <x-workspace.form-errors />
        <dl class="ws-data-grid ws-booking-facts">
            <div><dt>Session time</dt><dd><x-workspace.booking-time :at="$slot->starts_at" /></dd></div>
            <div><dt>Duration</dt><dd>{{ $skill->duration_minutes }} minutes</dd></div>
            <div><dt>Credits to reserve</dt><dd>{{ \App\Support\TimeCredits::format($skill->duration_minutes) }} {{ $skill->duration_minutes === 60 ? 'Time Credit' : 'Time Credits' }}</dd></div>
            <div><dt>Available balance</dt><dd>{{ \App\Support\TimeCredits::format($wallet?->available_minutes) }} Time Credits</dd></div>
        </dl>
        @if (! $wallet || $wallet->available_minutes < $skill->duration_minutes)
            <p class="ws-form-errors" role="status">You do not have enough available Time Credits to book this session.</p>
        @else
            <p class="ws-note">Your review releases payment based on whole minutes spent, up to the booked duration. Unused credits return to your wallet.</p>
        @endif
        <form class="ws-action-row ws-booking-actions" method="post" action="{{ route('workspace.bookings.store') }}">
            @csrf
            <input type="hidden" name="skill_id" value="{{ $skill->id }}">
            <input type="hidden" name="availability_id" value="{{ $slot->id }}">
            <x-workspace.button type="submit" :disabled="! $wallet || $wallet->available_minutes < $skill->duration_minutes">Confirm booking</x-workspace.button>
            <x-workspace.button variant="secondary" :href="route('workspace.explore.show', $skill)">Back to skill</x-workspace.button>
        </form>
    </x-workspace.card>
@endsection
