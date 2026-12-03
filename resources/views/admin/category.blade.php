@extends('layouts.admin', ['title' => $category->name, 'parent' => ['Skill categories', 'admin.categories.index']])

@section('content')
    <x-workspace.page-header :title="$category->name">
        <x-slot:actions><x-workspace.button :href="route('admin.categories.edit', $category)">Edit category</x-workspace.button></x-slot:actions>
    </x-workspace.page-header>
    <x-workspace.card title="Category details">
        <x-workspace.form-errors />
        <x-admin.facts :facts="['Slug' => $category->slug, 'Offerings' => $category->offerings_count]" />
        <div class="ws-booking-actions">
            @if ($category->offerings_count)
                <p>Move its offerings to another category before deleting this one.</p>
                <a class="ws-text-link" href="{{ route('admin.offerings.index', ['category' => $category->id]) }}">View related offerings</a>
            @else
                <x-workspace.confirm-booking-action id="delete-category" title="Delete category" method="DELETE" variant="danger" confirm
                    :action="route('admin.categories.destroy', $category)" :description="'Remove '.$category->name.' from the skill categories?'" />
            @endif
        </div>
    </x-workspace.card>
@endsection
