@props(['status'])
<x-workspace.badge :tone="in_array($status, [\App\Enums\BookingStatus::InProgress, \App\Enums\BookingStatus::AwaitingConfirmation, \App\Enums\BookingStatus::Cancelled], true) ? 'warm' : 'neutral'">
    {{ $status->label() }}
</x-workspace.badge>
