@extends('layouts.admin', ['title' => $title, 'parent' => ['Skill categories', 'admin.categories.index']])

@section('content')
    <x-workspace.page-header :title="$title" />
    <x-workspace.card title="Category details">
        <x-workspace.form-errors />
        <form action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" method="post" class="ws-form">
            @csrf
            @if ($category->exists) @method('PATCH') @endif
            <x-workspace.field id="category-name" name="name" label="Name" :value="\App\Support\FormInput::old('name', $category->name)" maxlength="100" required />
            <x-workspace.field id="category-slug" name="slug" label="Slug" :value="\App\Support\FormInput::old('slug', $category->slug)" maxlength="120" aria-describedby="category-slug-help" />
            <p class="ws-note" id="category-slug-help">Use lowercase letters, numbers, and hyphens. Leave blank to use the category name.</p>
            <div class="ws-action-row">
                <x-workspace.button type="submit">Save category</x-workspace.button>
                <x-workspace.button variant="secondary" :href="$category->exists ? route('admin.categories.show', $category) : route('admin.categories.index')">Cancel</x-workspace.button>
            </div>
        </form>
    </x-workspace.card>
@endsection
