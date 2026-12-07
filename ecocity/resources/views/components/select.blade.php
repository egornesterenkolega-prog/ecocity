@props(['name', 'label', 'options' => [], 'value' => null, 'placeholder' => null, 'required' => false, 'hint' => null])
@php
    $id = 'f-'.str_replace(['[', ']', '.'], '-', $name);
    $hasError = $errors->has($name);
    $describedBy = trim(($hint ? $id.'-hint ' : '').($hasError ? $id.'-error' : ''));
@endphp
<div class="form-field">
    <label for="{{ $id }}">{{ $label }}@if($required) <span aria-hidden="true">*</span>@endif</label>
    <select id="{{ $id }}" name="{{ $name }}" @if($required) required @endif @if($describedBy) aria-describedby="{{ $describedBy }}" @endif @if($hasError) aria-invalid="true" @endif>
        @if($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @foreach($options as $optValue => $optLabel)
            <option value="{{ $optValue }}" @selected((string) $optValue === (string) $value)>{{ $optLabel }}</option>
        @endforeach
    </select>
    @if($hint)<span class="form-hint" id="{{ $id }}-hint">{{ $hint }}</span>@endif
    @error($name)<span class="form-error" id="{{ $id }}-error">{{ $message }}</span>@enderror
</div>
