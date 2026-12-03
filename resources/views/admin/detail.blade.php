@extends('layouts.admin', ['title' => $title, 'parent' => $parent])

@section('content')
    <x-workspace.page-header :title="$title">
        <x-slot:actions><x-workspace.button variant="secondary" :href="route($parent[1])">Back to {{ strtolower($parent[0]) }}</x-workspace.button></x-slot:actions>
    </x-workspace.page-header>
    <x-workspace.card title="Details">
        <x-admin.facts :facts="$facts" />
    </x-workspace.card>
@endsection
