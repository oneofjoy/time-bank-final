@extends('layouts.admin', ['title' => $skill->title, 'parent' => ['Skill offerings', 'admin.offerings.index']])

@section('content')
    <x-workspace.page-header :title="$skill->title" />
    <x-workspace.card title="Offering details">
        <x-workspace.form-errors />
        <x-admin.facts :facts="[
            'Tutor' => $skill->tutor->name, 'Category' => $skill->category->name,
            'Level' => ucfirst($skill->level->value), 'Duration' => $skill->duration_minutes.' min',
            'Status' => $skill->is_active ? 'Active' : 'Inactive', 'Bookings' => $skill->bookings_count,
            'Created' => \App\Support\WorkspaceTime::format($skill->created_at, 'Y-m-d'), 'Description' => $skill->description,
        ]" />
        @if ($skill->is_active)
            <div class="ws-booking-actions">
                <x-workspace.confirm-booking-action id="deactivate-offering" title="Deactivate offering" method="PATCH" variant="danger" confirm
                    :action="route('admin.offerings.deactivate', $skill)" description="Deactivate this offering for new bookings? Existing bookings retain their terms." />
            </div>
        @endif
    </x-workspace.card>
@endsection
