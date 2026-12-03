@props(['name', 'id', 'bag' => 'default'])
@if ($message = $errors->getBag($bag)->first($name))
    <p class="ws-field-error" id="{{ $id }}-error">{{ $message }}</p>
@endif
