@extends('layouts.workspace', ['title' => 'My Learning'])

@section('content')
    <x-workspace.page-header title="My Learning" description="See the sessions you’ve booked and confirm completed lessons.">
        <x-slot:actions><x-workspace.button :href="route('workspace.explore')">Explore Skills</x-workspace.button></x-slot:actions>
    </x-workspace.page-header>
    <x-workspace.session-history :bookings="$bookings" :status="$status" route-name="workspace.learning"
        :empty-description="$status ? 'Try a different status to see other sessions.' : 'Book a teaching slot from Explore Skills to start learning.'" />
@endsection
