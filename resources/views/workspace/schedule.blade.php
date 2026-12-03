@extends('layouts.workspace', ['title' => 'My Schedule'])

@section('content')
    <x-workspace.page-header title="My Schedule" description="See learning and teaching appointments. Times are shown in {{ config('app.timezone') }}." />
    <x-workspace.card title="Schedule filters">
        <x-workspace.form-errors />
        <form class="ws-form" action="{{ route('workspace.schedule') }}" method="get">
            <div class="ws-form-options">
                <x-workspace.select id="schedule-role" name="role" label="Activity">
                    <option value="">All activities</option>
                    <option value="learning" @selected(($filters['role'] ?? '') === 'learning')>Learning</option>
                    <option value="teaching" @selected(($filters['role'] ?? '') === 'teaching')>Teaching</option>
                </x-workspace.select>
                <x-workspace.field id="schedule-from" name="from" label="From" type="date" :value="$filters['from'] ?? ''" />
                <x-workspace.field id="schedule-to" name="to" label="Through" type="date" :value="$filters['to'] ?? ''" />
            </div>
            <p class="ws-note">Choose a date range to include completed sessions.</p>
            <div class="ws-action-row">
                <x-workspace.button type="submit">Apply filters</x-workspace.button>
                <x-workspace.button variant="secondary" :href="route('workspace.schedule')">Reset filters</x-workspace.button>
            </div>
        </form>
    </x-workspace.card>
    <x-workspace.card title="Appointments">
        <x-workspace.booking-list :bookings="$bookings" :member="auth()->user()" by-date empty-title="No appointments match"
            empty-description="Try a different activity or date range, or book a session from Explore Skills." />
    </x-workspace.card>
@endsection
