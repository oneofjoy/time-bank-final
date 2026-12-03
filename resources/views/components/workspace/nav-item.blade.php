@props(['item'])
@php
    $active = request()->routeIs($item['route'], $item['pattern'] ?? $item['route'].'.*') && ($item['route'] !== 'workspace' || request()->routeIs('workspace'));
    if (request()->routeIs('workspace.bookings.show')) {
        $sessionGroup = request()->route('booking')->tutor_id === auth()->id() ? 'workspace.teaching' : 'workspace.learning';
        $active = $item['route'] === $sessionGroup;
    }
@endphp
<a href="{{ route($item['route']) }}" class="ws-nav-item" aria-label="{{ $item['label'] }}" title="{{ $item['label'] }}" @if ($active) aria-current="page" @endif>
    <x-workspace.icon :name="$item['icon']" />
    <span class="ws-nav-label">{{ $item['label'] }}</span>
</a>
