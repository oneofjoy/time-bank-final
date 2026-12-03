@props(['name', 'label', 'type' => 'text', 'autocomplete', 'help' => null, 'wide' => false])

@php
  $id = str_replace('_', '-', $name);
  $error = $errors->first($name);
  $descriptionIds = array_filter([$help ? $id.'-help' : null, $error ? $id.'-error' : null]);
  $passwordField = $type === 'password';
  $previous = $passwordField ? '' : old($name);
  $toggleLabel = $name === 'password_confirmation' ? 'confirmation password' : 'password';
@endphp

<div @class(['auth-field', 'auth-field--wide' => $wide])>
  <label class="label" for="{{ $id }}">{{ $label }}</label>
  <div @class(['auth-password' => $passwordField])>
    <input
      {{ $attributes->class('auth-input') }}
      id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}"
      @unless($passwordField) value="{{ is_string($previous) ? $previous : '' }}" @endunless
      @if($descriptionIds) aria-describedby="{{ implode(' ', $descriptionIds) }}" @endif
      @if($error) aria-invalid="true" @endif
      required
    >
    @if ($passwordField)
      <button aria-controls="{{ $id }}" aria-label="Show {{ $toggleLabel }}" class="auth-password-toggle label" data-password-toggle="{{ $toggleLabel }}" hidden type="button">Show</button>
    @endif
  </div>
  @if ($help)
    <p class="auth-help caption" id="{{ $id }}-help">{{ $help }}</p>
  @endif
  @if ($error)
    <p class="auth-error bodycopy-small" id="{{ $id }}-error">{{ $error }}</p>
  @endif
</div>
