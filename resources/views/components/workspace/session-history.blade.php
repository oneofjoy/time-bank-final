@props(['bookings', 'status', 'routeName', 'emptyDescription'])
<x-workspace.card title="Sessions">
    <x-workspace.form-errors />
    <nav aria-label="Session status" class="ws-action-row ws-status-filters">
        <x-workspace.button variant="secondary" :href="route($routeName)" :aria-current="$status ? null : 'page'">All sessions</x-workspace.button>
        @foreach (\App\Enums\BookingStatus::cases() as $state)
            <x-workspace.button variant="secondary" :href="route($routeName, ['status' => $state->value])"
                :aria-current="$status === $state->value ? 'page' : null">{{ $state->label() }}</x-workspace.button>
        @endforeach
    </nav>
    <x-workspace.booking-list :bookings="$bookings" :member="auth()->user()" empty-title="No sessions to show" :empty-description="$emptyDescription" material-links />
</x-workspace.card>
