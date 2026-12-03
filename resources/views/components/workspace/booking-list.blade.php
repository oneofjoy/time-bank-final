@props(['bookings', 'member', 'emptyTitle', 'emptyDescription', 'byDate' => false, 'materialLinks' => false])
@if ($bookings->isNotEmpty())
    @php
        $groups = $byDate
            ? $bookings->getCollection()->groupBy(fn ($booking) => $booking->starts_at->setTimezone(config('app.timezone'))->format('l, d M Y'))
            : [$bookings->getCollection()];
    @endphp
    @foreach ($groups as $day => $sessions)
        @if ($byDate)<h3 class="ws-schedule-date">{{ $day }}</h3>@endif
        <ul class="ws-slot-list">
            @foreach ($sessions as $booking)
                @php($teaching = $booking->tutor_id === $member->id)
                <li>
                    <div>
                        <strong>{{ $booking->skill_title }}</strong>
                        <p class="ws-note">{{ $teaching ? 'Teaching '.$booking->learner->name : 'Learning with '.$booking->tutor->name }}</p>
                        <p class="ws-note">
                            <x-workspace.booking-time :at="$booking->starts_at" :format="$byDate ? 'H:i T' : 'D, d M Y · H:i T'" />
                            · {{ $booking->duration_minutes }} min · {{ \App\Support\TimeCredits::format($booking->duration_minutes) }} credits
                        </p>
                    </div>
                    <div class="ws-slot-actions">
                        <x-workspace.booking-status :status="$booking->status" />
                        <x-workspace.button variant="secondary" :href="route('workspace.bookings.show', $booking)"
                            aria-label="View session details for {{ $booking->skill_title }}">View details</x-workspace.button>
                        @if ($materialLinks && $member->can('viewMaterials', $booking))
                            <a class="ws-text-link" href="{{ route('workspace.bookings.show', $booking) }}#learning-materials"
                                aria-label="Learning materials for {{ $booking->skill_title }}">Materials</a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endforeach
@else
    <x-workspace.empty-state icon="calendar" :title="$emptyTitle" :description="$emptyDescription" />
@endif
@if ($bookings->hasPages())
    <div class="ws-pagination">{{ $bookings->links() }}</div>
@endif
