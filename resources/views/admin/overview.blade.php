@extends('layouts.admin', ['title' => 'Administration overview'])

@section('content')
    <x-workspace.page-header title="Administration overview" description="Review membership, activity, credits, and stored materials." />
    <div class="ws-admin-metrics">
        @foreach ($metrics as $label => $value)
            <x-workspace.stat :label="$label" :value="$value" icon="overview" />
        @endforeach
    </div>
    <x-workspace.card title="Recent bookings">
        @forelse ($recent as $booking)
            <div class="ws-action-row ws-admin-activity">
                <a class="ws-text-link" href="{{ route('admin.bookings.show', $booking) }}">#{{ $booking->id }} {{ $booking->skill_title }}</a>
                <x-workspace.booking-status :status="$booking->status" />
                <span>{{ \App\Support\WorkspaceTime::format($booking->created_at) }}</span>
            </div>
        @empty
            <x-workspace.empty-state icon="calendar" title="No bookings recorded" description="New bookings will appear here." />
        @endforelse
    </x-workspace.card>
@endsection
