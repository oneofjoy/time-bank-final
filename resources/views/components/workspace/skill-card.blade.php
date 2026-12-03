@props(['skill'])
<article {{ $attributes->class('ws-card ws-catalog-card') }}>
    @if ($skill->cover_image_path)
        <img class="ws-skill-cover" src="{{ route('workspace.media.skill', $skill) }}" alt="" loading="lazy">
    @endif
    <div class="ws-catalog-copy">
        <div class="ws-action-row">
            <x-workspace.badge>{{ $skill->category->name }}</x-workspace.badge>
            <x-workspace.badge>{{ ucfirst($skill->level->value) }}</x-workspace.badge>
        </div>
        <h3><a href="{{ route('workspace.explore.show', $skill) }}">{{ $skill->title }}</a></h3>
        <p class="ws-note ws-long-copy">{{ \Illuminate\Support\Str::limit($skill->description, 145) }}</p>
        <div class="ws-catalog-tutor">
            <x-workspace.avatar :member="$skill->tutor" />
            <span>{{ $skill->tutor->name }}</span>
        </div>
        <p class="ws-catalog-meta">{{ $skill->duration_minutes }} min · {{ \App\Support\TimeCredits::format($skill->duration_minutes) }}
            {{ $skill->duration_minutes === 60 ? 'Time Credit' : 'Time Credits' }}</p>
    </div>
</article>
