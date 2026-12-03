@extends('layouts.workspace', ['title' => $skill->title, 'parent' => ['Explore Skills', 'workspace.explore']])

@section('content')
    <x-workspace.page-header :title="$skill->title" />
    <x-workspace.form-errors />
    <div class="ws-module-grid">
        <x-workspace.card title="About this skill">
            <x-workspace.skill-summary :skill="$skill" />
        </x-workspace.card>
        <x-workspace.card title="Meet your tutor">
            <div class="ws-profile-identity">
                <x-workspace.avatar :member="$skill->tutor" large />
                <strong>{{ $skill->tutor->name }}</strong>
            </div>
            @if (filled($skill->tutor->profile?->bio))
                <p class="ws-long-copy">{{ $skill->tutor->profile->bio }}</p>
            @else
                <p class="ws-note">This tutor hasn’t added a bio yet.</p>
            @endif
        </x-workspace.card>
    </div>
    <x-workspace.card title="Upcoming teaching slots" description="All times are shown in {{ config('app.timezone') }}.">
        @if ($slots->isNotEmpty())
            <ul class="ws-slot-list">
                @foreach ($slots as $slot)
                    <li>
                        <div>
                            <strong><time datetime="{{ $slot->starts_at->toIso8601String() }}">{{ $slot->starts_at->setTimezone(config('app.timezone'))->format('D, d M Y · H:i') }}</time></strong>
                            <p class="ws-note">{{ $skill->duration_minutes }} minutes</p>
                        </div>
                        <x-workspace.button variant="secondary" :href="route('workspace.explore.book', [$skill, $slot])"
                            aria-label="Book session on {{ $slot->starts_at->setTimezone(config('app.timezone'))->format('D, d M Y H:i T') }}">Book session</x-workspace.button>
                    </li>
                @endforeach
            </ul>
        @else
            <x-workspace.empty-state icon="calendar" title="No available teaching slots" description="Check back for future slots that match this session’s duration." />
        @endif
        <div class="ws-pagination">{{ $slots->links() }}</div>
    </x-workspace.card>
@endsection
