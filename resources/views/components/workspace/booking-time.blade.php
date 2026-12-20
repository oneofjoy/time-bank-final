@props(['at', 'format' => 'D, d M Y · H:i T'])
<time datetime="{{ $at->toIso8601String() }}">{{ \App\Support\WorkspaceTime::format($at, $format) }}</time>
