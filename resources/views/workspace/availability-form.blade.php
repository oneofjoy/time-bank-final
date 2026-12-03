@php($title = $slot->exists ? 'Edit teaching slot' : 'Add a teaching slot')
@extends('layouts.workspace', ['title' => $title, 'parent' => ['Availability', 'workspace.availability']])

@section('content')
    <x-workspace.page-header :title="$title" :description="'Enter your start and end times in '.$timezone.'.'" />
    <x-workspace.card title="Slot details">
        @if ($slot->bookings_exists)
            <x-workspace.empty-state icon="calendar" title="This slot has booking history" description="Its times and record must be preserved." />
        @elseif ($skills->isEmpty())
            <x-workspace.empty-state icon="skills" title="Add or activate a skill first" description="You need an active skill to set the slot duration.">
                <x-workspace.button variant="secondary" :href="route('workspace.skills')">Go to My Skills</x-workspace.button>
            </x-workspace.empty-state>
        @else
            @php($currentDuration = $slot->exists ? (int) $slot->starts_at->diffInMinutes($slot->ends_at) : null)
            @php($matchedSkill = $skills->firstWhere('duration_minutes', $currentDuration))
            <form class="ws-form" method="post" action="{{ $slot->exists ? route('workspace.availability.update', $slot) : route('workspace.availability.store') }}" data-slot-form>
                @csrf
                @if ($slot->exists) @method('PATCH') @endif
                <x-workspace.form-errors />
                <x-workspace.select id="slot-skill" name="skill_id" label="Skill for slot duration" aria-describedby="slot-skill-help" data-slot-skill required>
                    <option value="">Select an active skill</option>
                    @foreach ($skills as $skill)
                        <option value="{{ $skill->id }}" data-duration="{{ $skill->duration_minutes }}" @selected((string) \App\Support\FormInput::old('skill_id', $matchedSkill?->id) === (string) $skill->id)>
                            {{ $skill->title }} · {{ $skill->duration_minutes }} min
                        </option>
                    @endforeach
                </x-workspace.select>
                <p class="ws-note" id="slot-skill-help">The slot can be used by any of your active skills with the same duration.</p>
                <div class="ws-form-options">
                    <x-workspace.field id="slot-start" name="starts_at" label="Start time ({{ $timezone }})" type="datetime-local"
                        :value="\App\Support\FormInput::old('starts_at', $slot->starts_at?->setTimezone($timezone)->format('Y-m-d\TH:i'))" data-slot-start required />
                    <x-workspace.field id="slot-end" name="ends_at" label="End time ({{ $timezone }})" type="datetime-local"
                        :value="\App\Support\FormInput::old('ends_at', $slot->ends_at?->setTimezone($timezone)->format('Y-m-d\TH:i'))" data-slot-end required />
                </div>
                <div class="ws-action-row">
                    <x-workspace.button type="submit">{{ $slot->exists ? 'Save slot' : 'Add slot' }}</x-workspace.button>
                    <x-workspace.button variant="secondary" :href="route('workspace.availability')">Cancel</x-workspace.button>
                </div>
            </form>
        @endif
    </x-workspace.card>
@endsection
