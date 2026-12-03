@props(['href' => null, 'variant' => 'primary', 'type' => 'button'])
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class(['ws-button', 'ws-button--'.$variant]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class(['ws-button', 'ws-button--'.$variant]) }}>{{ $slot }}</button>
@endif
