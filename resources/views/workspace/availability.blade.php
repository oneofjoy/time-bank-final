@extends('layouts.workspace', ['title' => 'Availability'])

@section('content')
    <x-workspace.page-header title="Availability" description="Manage your teaching slots. All times are shown in WIB.">
        <x-slot:actions>
            <x-workspace.button :href="route('workspace.availability.create')"><x-workspace.icon name="plus" /> Add a slot</x-workspace.button>
        </x-slot:actions>
    </x-workspace.page-header>
    <x-workspace.card title="Teaching time slots">
        <x-workspace.form-errors />
        @if ($slots->isNotEmpty())
            <ul class="ws-slot-list">
                @foreach ($slots as $slot)
                    @php
                        $sameDay = \App\Support\WorkspaceTime::local($slot->starts_at)->isSameDay(\App\Support\WorkspaceTime::local($slot->ends_at));
                    @endphp
                    <li>
                        <div>
                            <strong><x-workspace.booking-time :at="$slot->starts_at" format="D, d M Y" /></strong>
                            <p class="ws-note">
                                <x-workspace.booking-time :at="$slot->starts_at" format="H:i" />
                                –
                                <x-workspace.booking-time :at="$slot->ends_at" :format="$sameDay ? 'H:i' : 'd M Y H:i'" />
                                · {{ (int) $slot->starts_at->diffInMinutes($slot->ends_at) }} min
                            </p>
                        </div>
                        <div class="ws-slot-actions">
                            @php
                                $isOpen = in_array($slot->id, $openIds, true);
                                $status = match (true) {
                                    (bool) $slot->has_active_booking => 'Booked',
                                    $slot->starts_at->isPast() => 'Past',
                                    $isOpen => 'Open',
                                    default => 'Unavailable',
                                };
                            @endphp
                            <x-workspace.badge :tone="$isOpen ? 'neutral' : 'warm'">{{ $status }}</x-workspace.badge>
                            @if ($slot->bookings_exists)
                                <span class="ws-note">Booking history</span>
                            @else
                                <a class="ws-text-link" href="{{ route('workspace.availability.edit', $slot) }}" aria-label="Edit slot on {{ \App\Support\WorkspaceTime::format($slot->starts_at) }}">Edit</a>
                                <details class="ws-delete-details">
                                    <summary>Remove</summary>
                                    <form method="post" action="{{ route('workspace.availability.destroy', $slot) }}">
                                        @csrf
                                        @method('DELETE')
                                        <label class="ws-check"><input type="checkbox" name="confirm" value="1" required> Remove this slot</label>
                                        <x-workspace.button type="submit" variant="danger">Confirm removal</x-workspace.button>
                                    </form>
                                </details>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="ws-pagination">{{ $slots->links() }}</div>
        @else
            <x-workspace.empty-state icon="clock" title="You haven’t added any teaching slots" description="Add a slot for a time you can teach one of your active skills." />
        @endif
    </x-workspace.card>
@endsection
