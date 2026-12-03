@extends('layouts.workspace', ['title' => 'Settings'])

@section('content')
    <x-workspace.page-header title="Settings" description="Manage your sign-in details and password." />
    <div class="ws-module-grid">
        <x-workspace.card title="Account information" description="Confirm your current password when changing your username or email.">
            <form class="ws-form" method="post" action="{{ route('workspace.settings.update') }}">
                @csrf
                @method('PATCH')
                <x-workspace.form-errors bag="account" />
                <x-workspace.field id="settings-name" name="name" label="Name" :value="\App\Support\FormInput::old('name', $member->name)" error-bag="account" autocomplete="name" maxlength="120" required />
                <x-workspace.field id="settings-username" name="username" label="Username" :value="\App\Support\FormInput::old('username', $member->username)" error-bag="account" autocomplete="username" maxlength="30" required />
                <x-workspace.field id="settings-email" name="email" label="Email" type="email" :value="\App\Support\FormInput::old('email', $member->email)" error-bag="account" autocomplete="email" maxlength="255" required />
                <x-workspace.field id="account-current-password" name="current_password" type="password" label="Current password" error-bag="account" autocomplete="current-password" />
                <div><x-workspace.button type="submit">Save account information</x-workspace.button></div>
            </form>
        </x-workspace.card>
        <x-workspace.card title="Change password" description="Use at least 12 characters for your new password.">
            <form class="ws-form" method="post" action="{{ route('workspace.settings.password') }}">
                @csrf
                @method('PUT')
                <x-workspace.form-errors bag="password" />
                <x-workspace.field id="password-current" name="current_password" type="password" label="Current password" error-bag="password" autocomplete="current-password" required />
                <x-workspace.field id="password-new" name="password" type="password" label="New password" error-bag="password" autocomplete="new-password" minlength="12" required />
                <x-workspace.field id="password-confirmation" name="password_confirmation" type="password" label="Confirm new password" error-bag="password" autocomplete="new-password" required />
                <div><x-workspace.button type="submit">Change password</x-workspace.button></div>
            </form>
        </x-workspace.card>
    </div>
@endsection
