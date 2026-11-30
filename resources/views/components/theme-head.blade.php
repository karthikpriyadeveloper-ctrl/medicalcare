@php
    $theme = is_array($clinicTheme ?? null) && $clinicTheme !== []
        ? $clinicTheme
        : \App\Services\ThemeService::resolveClinicTheme();
    $serverMode = $activeThemeMode ?? ($theme['mode'] ?? 'light');
    $clinicDefaultMode = $theme['mode'] ?? 'light';
    $clinicCode = $theme['clinic_code'] ?? 'default';
    $storageKey = 'mc_theme_mode_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $clinicCode);
    $hasUserDbPref = auth()->check() && is_string(auth()->user()?->theme_preference) && in_array(auth()->user()->theme_preference, ['light', 'dark', 'system'], true);
@endphp

<meta name="mc-theme-endpoint" content="{{ route('theme.preference.update') }}">
<meta name="mc-theme-storage-key" content="{{ $storageKey }}">
<meta name="mc-clinic-default-mode" content="{{ $clinicDefaultMode }}">

<style id="mc-dynamic-theme">
:root {
    --mc-primary: {{ $theme['primary'] }};
    --mc-primary-dark: {{ $theme['primary_dark'] }};
    --mc-primary-soft: {{ $theme['primary_light'] }};
    --mc-primary-rgb: {{ $theme['primary_rgb'] }};
    --mc-on-primary: {{ $theme['on_primary'] }};
    --mc-secondary: {{ $theme['secondary'] }};
    --mc-secondary-dark: {{ $theme['secondary_dark'] }};
    --mc-secondary-soft: {{ $theme['secondary_light'] }};
    --mc-secondary-rgb: {{ $theme['secondary_rgb'] }};
    --mc-on-secondary: {{ $theme['on_secondary'] }};
    --mc-teal: {{ $theme['secondary'] }};
    --bs-primary: {{ $theme['primary'] }};
    --bs-primary-rgb: {{ $theme['primary_rgb'] }};
    --bs-link-color: {{ $theme['primary'] }};
    --bs-link-hover-color: {{ $theme['primary_dark'] }};
}
@if(($theme['primary_is_light'] ?? '0') === '1')
:root {
    --mc-btn-primary-border: #cbd5e1;
}
[data-theme="dark"] {
    --mc-btn-primary-border: #475569;
}
@endif
</style>

<script>
(function () {
    var storageKey = @json($storageKey);
    var serverMode = @json($serverMode);
    var hasUserDbPref = @json($hasUserDbPref);
    var mode = serverMode;

    if (!hasUserDbPref) {
        try {
            var saved = window.localStorage.getItem(storageKey);
            if (saved === 'light' || saved === 'dark' || saved === 'system') {
                mode = saved;
            }
        } catch (e) {}
    } else {
        try {
            window.localStorage.setItem(storageKey, serverMode);
        } catch (e) {}
    }

    var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    var resolved = mode === 'system' ? (prefersDark ? 'dark' : 'light') : mode;

    document.documentElement.setAttribute('data-theme', resolved);
    document.documentElement.setAttribute('data-bs-theme', resolved);
    document.documentElement.setAttribute('data-theme-mode', mode);
})();
</script>
