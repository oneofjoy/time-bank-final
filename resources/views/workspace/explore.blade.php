@extends('layouts.workspace', ['title' => 'Explore Skills'])

@section('content')
    <x-workspace.page-header title="Explore Skills" description="Find a skill to learn from another TimeBank member." />
    <x-workspace.card title="Find a skill">
        <form class="ws-explore-form" method="get" action="{{ route('workspace.explore') }}">
            <x-workspace.form-errors />
            <x-workspace.field id="skill-search" name="q" label="Search skills or tutors" type="search" :value="$filters['q'] ?? ''" placeholder="e.g. Watercolor" maxlength="120" />
            <div class="ws-form-options">
                <x-workspace.select id="skill-category" name="category" label="Category">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) ($filters['category'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </x-workspace.select>
                <x-workspace.select id="skill-level" name="level" label="Level">
                    <option value="">Any level</option>
                    @foreach (\App\Enums\SkillLevel::cases() as $level)
                        <option value="{{ $level->value }}" @selected(($filters['level'] ?? null) === $level->value)>{{ ucfirst($level->value) }}</option>
                    @endforeach
                </x-workspace.select>
                <x-workspace.select id="skill-duration" name="duration" label="Duration">
                    <option value="">Any duration</option>
                    @foreach (config('timebank.session_durations') as $duration)
                        <option value="{{ $duration }}" @selected((string) ($filters['duration'] ?? '') === (string) $duration)>{{ $duration }} minutes</option>
                    @endforeach
                </x-workspace.select>
                <x-workspace.select id="skill-sort" name="sort" label="Sort by">
                    <option value="recent" @selected(($filters['sort'] ?? 'recent') === 'recent')>Recently added</option>
                    <option value="title" @selected(($filters['sort'] ?? 'recent') === 'title')>Skill title</option>
                </x-workspace.select>
            </div>
            <div class="ws-action-row">
                <x-workspace.button type="submit">Apply filters</x-workspace.button>
                <x-workspace.button variant="secondary" :href="route('workspace.explore')">Reset filters</x-workspace.button>
            </div>
        </form>
    </x-workspace.card>

    <section aria-labelledby="skill-listings-title">
        <div class="ws-section-heading">
            <h2 id="skill-listings-title">Skill listings</h2>
            <span class="ws-note">{{ $skills->total() }} {{ $skills->total() === 1 ? 'skill' : 'skills' }}</span>
        </div>
        @if ($skills->isNotEmpty())
            <div class="ws-catalog-grid">
                @foreach ($skills as $skill)
                    <x-workspace.skill-card :skill="$skill" />
                @endforeach
            </div>
        @else
            <x-workspace.empty-state icon="compass" title="No matching skills" description="Try a different search or reset the filters." />
        @endif
        <div class="ws-pagination">{{ $skills->links() }}</div>
    </section>
@endsection
