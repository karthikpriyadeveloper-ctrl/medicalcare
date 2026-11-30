@props([
    'name',
    'id' => null,
    'value' => '',
    'placeholder' => '',
    'autocomplete' => null,
    'size' => null,
    'required' => false,
    'minlength' => null,
    'errorKey' => null,
    'showError' => true,
])

@php
    $resolvedErrorKey = $errorKey ?? $name;
    $hasError = $errors->has($resolvedErrorKey);
    $sizeClass = match ($size) {
        'lg' => 'form-control-lg',
        'sm' => 'form-control-sm',
        default => '',
    };
    $inputId = $id ?: ('mc_pwd_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $name) . '_' . substr(md5($name . uniqid('', true)), 0, 6));
@endphp

<div class="mc-password-field position-relative">
    <input type="password"
           id="{{ $inputId }}"
           name="{{ $name }}"
           value="{{ $value }}"
           @if($placeholder !== '') placeholder="{{ $placeholder }}" @endif
           @if($autocomplete !== null) autocomplete="{{ $autocomplete }}" @endif
           @if($minlength !== null) minlength="{{ $minlength }}" @endif
           @if($required) required @endif
           {{ $attributes->class(['form-control', $sizeClass, 'mc-password-input', 'is-invalid' => $hasError]) }}>
    <button type="button"
            class="mc-password-toggle"
            data-mc-password-toggle
            data-target-id="{{ $inputId }}"
            aria-label="Show password"
            aria-pressed="false"
            title="Show password">
        <i class="bi bi-eye" aria-hidden="true"></i>
    </button>
</div>
@if($showError && $hasError)
    <div class="invalid-feedback d-block">{{ $errors->first($resolvedErrorKey) }}</div>
@endif
