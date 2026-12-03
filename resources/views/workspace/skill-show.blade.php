@extends('layouts.workspace', ['title' => $skill->title, 'parent' => ['My Skills', 'workspace.skills']])

@section('content')
    <x-workspace.page-header :title="$skill->title">
        <x-slot:actions><x-workspace.button :href="route('workspace.skills.edit', $skill)">Edit skill</x-workspace.button></x-slot:actions>
    </x-workspace.page-header>
    <x-workspace.card title="Skill details">
        <x-workspace.skill-summary :skill="$skill" />
    </x-workspace.card>
    <x-workspace.card title="Manage visibility and deletion">
        <x-workspace.form-errors />
        <div class="ws-action-row">
            <x-workspace.badge :tone="$skill->is_active ? 'neutral' : 'warm'">{{ $skill->is_active ? 'Active' : 'Inactive' }}</x-workspace.badge>
            <form method="post" action="{{ route('workspace.skills.status', $skill) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="is_active" value="{{ $skill->is_active ? '0' : '1' }}">
                <x-workspace.button type="submit" variant="secondary">{{ $skill->is_active ? 'Deactivate skill' : 'Activate skill' }}</x-workspace.button>
            </form>
        </div>
        @if ($skill->bookings_exists)
            <p class="ws-note">This skill has booking history. Deactivate it to hide it from Explore Skills.</p>
        @else
            <details class="ws-delete-details" @if ($errors->has('confirm')) open @endif>
                <summary>Delete skill</summary>
                <form class="ws-form" method="post" action="{{ route('workspace.skills.destroy', $skill) }}">
                    @csrf
                    @method('DELETE')
                    <label class="ws-check"><input type="checkbox" name="confirm" value="1" required> Permanently delete this skill</label>
                    <div><x-workspace.button type="submit" variant="danger">Confirm deletion</x-workspace.button></div>
                </form>
            </details>
        @endif
    </x-workspace.card>
@endsection
