@props(['id', 'label', 'errorBag' => 'default', 'type' => 'text'])
@php
    $name = $attributes->get('name', $id);
    $invalid = $errors->getBag($errorBag)->has($name);
    $describedBy = trim(($attributes->get('aria-describedby') ?? '').($invalid ? ' '.$id.'-error' : ''));
    $control = $attributes->except('aria-describedby')->merge([
        'aria-invalid' => $invalid ? 'true' : null,
        'aria-describedby' => $describedBy ?: null,
    ]);
@endphp
<div class="ws-field">
    <label for="{{ $id }}">{{ $label }}</label>
    <input id="{{ $id }}" type="{{ $type }}" {{ $control }}>
    <x-workspace.field-error :name="$name" :id="$id" :bag="$errorBag" />
</div>
