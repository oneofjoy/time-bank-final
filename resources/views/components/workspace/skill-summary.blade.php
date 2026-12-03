@props(['skill'])
<div class="ws-skill-summary">
    @if ($skill->cover_image_path)
        <img class="ws-skill-cover" src="{{ route('workspace.media.skill', $skill) }}" alt="">
    @endif
    <dl class="ws-skill-facts">
        <div><dt>Category</dt><dd>{{ $skill->category->name }}</dd></div>
        <div><dt>Level</dt><dd>{{ ucfirst($skill->level->value) }}</dd></div>
        <div><dt>Duration</dt><dd>{{ $skill->duration_minutes }} minutes</dd></div>
        <div><dt>Time Credits</dt><dd>{{ \App\Support\TimeCredits::format($skill->duration_minutes) }}</dd></div>
    </dl>
    <p class="ws-long-copy">{{ $skill->description }}</p>
</div>
