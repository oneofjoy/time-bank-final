@props(['label'])
<div {{ $attributes->class('ws-table-scroll') }} role="region" aria-label="{{ $label }}" tabindex="0">
    <table class="ws-table">
        <caption class="sr-only">{{ $label }}</caption>
        {{ $slot }}
    </table>
</div>
