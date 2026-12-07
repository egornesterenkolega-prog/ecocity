@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null, 'rows' => 4, 'autocomplete' => null, 'maxlength' => null, 'min' => null, 'max' => null, 'step' => null])
@php
    $id = 'f-'.str_replace(['[', ']', '.'], '-', $name);
    $hasError = $errors->has($name);
    $describedBy = trim(($hint ? $id.'-hint ' : '').($hasError ? $id.'-error' : ''));
    $isPassword = $type === 'password';
@endphp
<div class="form-field">
    <label for="{{ $id }}">{{ $label }}@if($required) <span aria-hidden="true">*</span>@endif</label>
    @if($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" @if($required) required @endif @if($maxlength) maxlength="{{ $maxlength }}" @endif @if($describedBy) aria-describedby="{{ $describedBy }}" @endif @if($hasError) aria-invalid="true" @endif>{{ $value }}</textarea>
    @else
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" @if(! $isPassword) value="{{ $value }}" @endif @if($required) required @endif @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif @if($maxlength) maxlength="{{ $maxlength }}" @endif @if($min !== null) min="{{ $min }}" @endif @if($max !== null) max="{{ $max }}" @endif @if($step !== null) step="{{ $step }}" @endif @if($describedBy) aria-describedby="{{ $describedBy }}" @endif @if($hasError) aria-invalid="true" @endif>
    @endif
    @if($hint)<span class="form-hint" id="{{ $id }}-hint">{{ $hint }}</span>@endif
    @error($name)<span class="form-error" id="{{ $id }}-error">{{ $message }}</span>@enderror
</div>
