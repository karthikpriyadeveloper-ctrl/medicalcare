@props([
    'size' => 40,
    'fallbackIcon' => 'bi-hospital',
    'class' => '',
])

@php
    $logoUrl = $clinicSettings['clinic_logo'] ?? null;
    $clinicTitle = $clinicSettings['clinic_name'] ?? 'Medicare Clinic';
    $hasCustomLogo = is_string($logoUrl)
        && $logoUrl !== ''
        && (str_starts_with($logoUrl, 'data:image/') || str_starts_with($logoUrl, 'https://') || str_starts_with($logoUrl, 'http://') || str_starts_with($logoUrl, '/'));
@endphp

@if($hasCustomLogo)
    <span {{ $attributes->merge(['class' => 'd-inline-flex align-items-center justify-content-center bg-white rounded-3 overflow-hidden shadow-sm border border-light-subtle flex-shrink-0 ' . $class]) }}
          style="width: {{ (int) $size }}px; height: {{ (int) $size }}px; padding: 2px;">
        <img src="{{ $logoUrl }}"
             alt="{{ $clinicTitle }} Logo"
             style="width: 100%; height: 100%; object-fit: contain;">
    </span>
@else
    <span {{ $attributes->merge(['class' => 'mc-brand-icon flex-shrink-0 ' . $class]) }}
          style="width: {{ (int) $size }}px; height: {{ (int) $size }}px;">
        <i class="bi {{ $fallbackIcon }}"></i>
    </span>
@endif
