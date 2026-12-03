@props(['at', 'format' => 'D, d M Y · H:i T'])
<time datetime="{{ $at->toIso8601String() }}">{{ $at->setTimezone(config('app.timezone'))->format($format) }}</time>
