@props(['label', 'items', 'icon'])
<details {{ $attributes->class('ws-nav-group') }} data-nav-group="{{ $label }}" open>
    <summary class="ws-nav-heading">
        <x-workspace.icon :name="$icon" />
        <span>{{ $label }}</span>
        <x-workspace.icon name="chevron" class="ws-nav-chevron" />
    </summary>
    <div class="ws-nav-links">
        @foreach ($items as $item)
            <x-workspace.nav-item :item="$item" />
        @endforeach
    </div>
</details>
