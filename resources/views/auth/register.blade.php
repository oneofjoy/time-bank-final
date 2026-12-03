@extends('layouts.auth', [
  'title' => 'Create Account',
  'heading' => 'Create your account',
  'description' => 'One TimeBank account to learn and teach.',
  'registration' => true,
])

@section('content')
  <form action="{{ route('register.store') }}" class="auth-form" method="post" data-auth-form>
    @csrf
    <fieldset class="auth-fields">
      <x-auth-field name="name" label="Full name" autocomplete="name" maxlength="120"/>
      <x-auth-field name="username" label="Username" autocomplete="username" autocapitalize="none" spellcheck="false" minlength="3" maxlength="30" help="3–30 letters, numbers, or underscores."/>
      <x-auth-field name="email" label="Email address" type="email" autocomplete="email" maxlength="255" :wide="true"/>
      <x-auth-field name="password" label="Password" type="password" autocomplete="new-password" minlength="12" maxlength="72" help="Use at least 12 characters."/>
      <x-auth-field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" maxlength="72"/>
      <button class="button button--primary auth-submit" type="submit" data-pending-label="Creating account…">
        <span data-submit-label>Create Account</span> <span aria-hidden="true">→</span>
      </button>
    </fieldset>
  </form>
  <p class="auth-switch bodycopy-small">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
@endsection
