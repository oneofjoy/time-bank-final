@php
    $title = $skill->exists ? 'Edit skill' : 'Add a skill';
@endphp
@extends('layouts.workspace', ['title' => $title, 'parent' => ['My Skills', 'workspace.skills']])

@section('content')
    <x-workspace.page-header :title="$title" description="Describe what members will learn and how long the session takes." />
    <x-workspace.card title="Skill information">
        @if ($categories->isEmpty())
            <x-workspace.empty-state icon="skills" title="No skill categories available" description="An administrator must add a category before you can save a skill." />
        @else
            <form class="ws-form" method="post" enctype="multipart/form-data" data-image-form
                action="{{ $skill->exists ? route('workspace.skills.update', $skill) : route('workspace.skills.store') }}">
                @csrf
                @if ($skill->exists) @method('PATCH') @endif
                <x-workspace.form-errors />
                <x-workspace.field id="skill-title" name="title" label="Title" :value="\App\Support\FormInput::old('title', $skill->title)" maxlength="150" required />
                <x-workspace.textarea id="skill-description" name="description" label="Description" rows="5" maxlength="5000" required>{{ \App\Support\FormInput::old('description', $skill->description) }}</x-workspace.textarea>
                <div class="ws-form-options">
                    <x-workspace.select id="skill-category" name="skill_category_id" label="Category" required>
                        <option value="">Select a category</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) \App\Support\FormInput::old('skill_category_id', $skill->skill_category_id) === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </x-workspace.select>
                    <x-workspace.select id="skill-level" name="level" label="Level" required>
                        <option value="">Select a level</option>
                        @foreach (\App\Enums\SkillLevel::cases() as $level)
                            <option value="{{ $level->value }}" @selected(\App\Support\FormInput::old('level', $skill->level?->value) === $level->value)>{{ ucfirst($level->value) }}</option>
                        @endforeach
                    </x-workspace.select>
                    <x-workspace.select id="skill-duration" name="duration_minutes" label="Session duration" required>
                        <option value="">Select a duration</option>
                        @foreach (config('timebank.session_durations') as $minutes)
                            <option value="{{ $minutes }}" @selected((string) \App\Support\FormInput::old('duration_minutes', $skill->duration_minutes) === (string) $minutes)>{{ $minutes }} minutes</option>
                        @endforeach
                    </x-workspace.select>
                </div>
                <x-workspace.field id="skill-cover" name="cover" label="Cover image (optional)" type="file" accept="image/jpeg,image/png,image/webp"
                    aria-describedby="skill-cover-help" data-image-file />
                <p class="ws-note" id="skill-cover-help">JPEG, PNG, or WebP, up to 2 MB and 4096 × 4096 pixels.</p>
                <img class="ws-cover-preview" alt="Selected cover image preview" data-image-preview hidden>
                @if ($skill->cover_image_path)
                    <label class="ws-check"><input type="checkbox" name="remove_cover" value="1" data-image-remove @checked(\App\Support\FormInput::old('remove_cover'))> Remove current cover image</label>
                @endif
                @unless ($skill->exists)
                    <input type="hidden" name="is_active" value="0">
                    <label class="ws-check"><input type="checkbox" name="is_active" value="1" @checked(\App\Support\FormInput::old('is_active', '1'))> Publish in Explore Skills</label>
                @endunless
                <div class="ws-action-row">
                    <x-workspace.button type="submit">{{ $skill->exists ? 'Save skill' : 'Add skill' }}</x-workspace.button>
                    <x-workspace.button variant="secondary" :href="$skill->exists ? route('workspace.skills.show', $skill) : route('workspace.skills')">Cancel</x-workspace.button>
                </div>
            </form>
        @endif
    </x-workspace.card>
@endsection
