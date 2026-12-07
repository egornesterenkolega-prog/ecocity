@props(['name', 'label', 'checked' => false, 'required' => false, 'value' => '1'])
@php
    $id = 'f-'.str_replace(['[', ']', '.'], '-', $name);
    $errKey = str_replace(['[', ']'], ['.', ''], $name);
    $hasError = $errors->has($errKey);
@endphp
<div class="form-field">
    <label class="choice" for="{{ $id }}">
        <input id="{{ $id }}" type="checkbox" name="{{ $name }}" value="{{ $value }}" @checked($checked) @if($required) required @endif @if($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
        <span>{{ $label }}@if($required) <span aria-hidden="true">*</span>@endif</span>
    </label>
    @error($errKey)<span class="form-error" id="{{ $id }}-error">{{ $message }}</span>@enderror
</div>
