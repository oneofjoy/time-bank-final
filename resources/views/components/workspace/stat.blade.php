@props(['label', 'value', 'icon', 'tone' => 'neutral', 'detail' => null])
<div {{ $attributes->class(['ws-stat', 'ws-stat--'.$tone]) }}>
    <div class="ws-stat-heading"><x-workspace.icon :name="$icon" /><span>{{ $label }}</span></div>
    <p class="ws-stat-value">{{ $value }}</p>
    @if ($detail)<p class="ws-stat-detail">{{ $detail }}</p>@endif
    {{ $slot }}
</div>
