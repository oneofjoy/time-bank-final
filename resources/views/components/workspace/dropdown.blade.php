@props(['label'])
<details {{ $attributes->class('ws-dropdown') }} data-dropdown>
    <summary aria-label="{{ $label }}">{{ $trigger }}</summary>
    <div class="ws-dropdown-panel">{{ $slot }}</div>
</details>
