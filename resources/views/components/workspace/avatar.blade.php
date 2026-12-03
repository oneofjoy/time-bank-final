@props(['member', 'large' => false])
@php
    $initials = collect(preg_split('/\s+/u', trim($member->name), -1, PREG_SPLIT_NO_EMPTY))
        ->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('');
@endphp
<span {{ $attributes->class(['ws-avatar', 'ws-avatar--large' => $large]) }} aria-hidden="true">
    {{ mb_strtoupper($initials) }}
    @if ($member->profile?->avatar_path)
        <img src="{{ route('workspace.media.avatar', $member) }}" alt="" data-avatar-image>
    @endif
</span>
