@props(['tone' => 'neutral'])
<span {{ $attributes->class(['ws-badge', 'ws-badge--'.$tone]) }}>{{ $slot }}</span>
