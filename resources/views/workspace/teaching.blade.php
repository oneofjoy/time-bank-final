@extends('layouts.workspace', ['title' => 'My Teaching'])

@section('content')
    <x-workspace.page-header title="My Teaching" description="Manage meetings and track the sessions you teach.">
        <x-slot:actions><x-workspace.button variant="secondary" :href="route('workspace.availability')">Manage availability</x-workspace.button></x-slot:actions>
    </x-workspace.page-header>
    <x-workspace.session-history :bookings="$bookings" :status="$status" route-name="workspace.teaching"
        :empty-description="$status ? 'Try a different status to see other sessions.' : 'Sessions appear here when members book your teaching slots.'" />
@endsection
