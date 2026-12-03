@props(['icon', 'label'])
<button type="button" aria-label="{{ $label }}" title="{{ $label }}" {{ $attributes->class('ws-icon-button') }}>
    <x-workspace.icon :name="$icon" />
</button>
