@extends('layouts.workspace', ['title' => 'My Skills'])

@section('content')
    <x-workspace.page-header title="My Skills" description="Manage the skills you teach on TimeBank.">
        <x-slot:actions>
            <x-workspace.button :href="route('workspace.skills.create')"><x-workspace.icon name="plus" /> Add a skill</x-workspace.button>
        </x-slot:actions>
    </x-workspace.page-header>
    <x-workspace.card title="Your skill offerings">
        @if ($skills->isNotEmpty())
            <x-workspace.table label="Your skill offerings">
                <thead><tr><th scope="col">Skill</th><th scope="col">Duration</th><th scope="col">Status</th><th scope="col">Manage</th></tr></thead>
                <tbody>
                    @foreach ($skills as $skill)
                        <tr>
                            <th scope="row">
                                <a class="ws-text-link" href="{{ route('workspace.skills.show', $skill) }}">{{ $skill->title }}</a>
                                <p class="ws-note">{{ $skill->category->name }} · {{ ucfirst($skill->level->value) }}</p>
                            </th>
                            <td>{{ $skill->duration_minutes }} min</td>
                            <td><x-workspace.badge :tone="$skill->is_active ? 'neutral' : 'warm'">{{ $skill->is_active ? 'Active' : 'Inactive' }}</x-workspace.badge></td>
                            <td><a class="ws-text-link" href="{{ route('workspace.skills.edit', $skill) }}" aria-label="Edit {{ $skill->title }}">Edit</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-workspace.table>
            <div class="ws-pagination">{{ $skills->links() }}</div>
        @else
            <x-workspace.empty-state icon="skills" title="You haven’t added any skills yet" description="Add your first skill to start teaching on TimeBank." />
        @endif
    </x-workspace.card>
@endsection
