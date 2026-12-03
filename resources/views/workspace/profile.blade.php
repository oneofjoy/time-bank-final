@extends('layouts.workspace', ['title' => 'My Profile'])

@section('content')
    <x-workspace.page-header title="My Profile" description="Update your display name, bio, and profile picture." />
    <x-workspace.card title="Member information">
        <div class="ws-profile-identity">
            <x-workspace.avatar :member="$member" large />
            <div><strong>{{ $member->name }}</strong><p>{{ '@'.$member->username }}</p></div>
        </div>
        <dl class="ws-data-grid">
            <div><dt>Username</dt><dd>{{ $member->username }}</dd></div>
            <div><dt>Email</dt><dd>{{ $member->email }}</dd></div>
        </dl>
    </x-workspace.card>
    <x-workspace.card title="Edit profile">
        <form action="{{ route('workspace.profile.update') }}" method="post" enctype="multipart/form-data" class="ws-form" data-image-form>
            @csrf
            @method('PATCH')
            <x-workspace.form-errors />
            <x-workspace.field id="profile-name" name="name" label="Display name" :value="\App\Support\FormInput::old('name', $member->name)" autocomplete="name" maxlength="120" required />
            <x-workspace.textarea id="profile-bio" name="bio" label="Bio" rows="4" maxlength="1500">{{ \App\Support\FormInput::old('bio', $member->profile?->bio) }}</x-workspace.textarea>
            <x-workspace.field id="profile-avatar" name="avatar" type="file" label="Profile picture" accept="image/jpeg,image/png,image/webp"
                aria-describedby="profile-avatar-help" data-image-file />
            <p class="ws-note" id="profile-avatar-help">JPEG, PNG, or WebP, up to 2 MB and 4096 × 4096 pixels.</p>
            <img class="ws-avatar-preview" alt="Selected profile picture preview" data-image-preview hidden>
            @if ($member->profile?->avatar_path)
                <label class="ws-check"><input type="checkbox" name="remove_avatar" value="1" data-image-remove @checked(\App\Support\FormInput::old('remove_avatar'))> Remove current profile picture</label>
            @endif
            <div><x-workspace.button type="submit">Save profile</x-workspace.button></div>
        </form>
    </x-workspace.card>
@endsection
