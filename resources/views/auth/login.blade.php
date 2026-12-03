@extends('layouts.auth', [
  'title' => 'Log In',
  'heading' => 'Log in to TimeBank',
  'description' => 'Find a skill to learn or share what you know.',
])

@section('content')
  <form action="{{ route('login.store') }}" class="auth-form" method="post" data-auth-form>
    @csrf
    <fieldset class="auth-fields">
      <x-auth-field name="identifier" label="Email or username" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="255"/>
      <x-auth-field name="password" label="Password" type="password" autocomplete="current-password" maxlength="72"/>
      <button class="button button--primary auth-submit" type="submit" data-pending-label="Signing in…">
        <span data-submit-label>Log In</span> <span aria-hidden="true">→</span>
      </button>
    </fieldset>
  </form>
  <p class="auth-switch bodycopy-small">New to TimeBank? <a href="{{ route('register') }}">Create an account</a></p>
@endsection
