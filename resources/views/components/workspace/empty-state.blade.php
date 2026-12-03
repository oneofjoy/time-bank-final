@props(['title', 'icon', 'description'])
<div {{ $attributes->class('ws-empty') }}>
    <span class="ws-empty-icon"><x-workspace.icon :name="$icon" /></span>
    <div>
        <h3>{{ $title }}</h3>
        <p>{{ $description }}</p>
    </div>
    {{ $slot }}
</div>
