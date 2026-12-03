@extends('layouts.admin')

@section('title', 'Website Settings - Admin Panel')
@section('page-title', 'Website Settings & Legal Pages')

@section('content')
<form action="{{ route('admin.settings.update') }}" method="POST">
    @csrf
    @method('PUT')

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="mc-card p-4 mb-4">
                <h5 class="mb-3">Color Theme &amp; Appearance</h5>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Healthcare Palette Presets</label>
                    <div class="d-grid gap-2">
                        @foreach($themePresets as $presetKey => $preset)
                            <label class="border rounded-3 p-2 d-flex align-items-center justify-content-between cursor-pointer {{ ($themeConfig['preset'] ?? '') === $presetKey ? 'border-primary bg-primary-subtle' : '' }}">
                                <span class="d-flex align-items-center gap-2">
                                    <input type="radio" name="theme_preset" value="{{ $presetKey }}"
                                           data-primary="{{ $preset['primary'] }}"
                                           data-secondary="{{ $preset['secondary'] }}"
                                           class="form-check-input mt-0 js-theme-preset"
                                           @checked(($themeConfig['preset'] ?? '') === $presetKey)>
                                    <span class="small fw-semibold">{{ $preset['name'] }}</span>
                                </span>
                                <span class="d-inline-flex gap-1">
                                    <span class="rounded-circle border" style="width:18px;height:18px;background:{{ $preset['primary'] }};"></span>
                                    <span class="rounded-circle border" style="width:18px;height:18px;background:{{ $preset['secondary'] }};"></span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Primary Color</label>
                        <input type="color" name="theme_primary_color" id="themePrimaryInput" value="{{ old('theme_primary_color', $themeConfig['primary']) }}" class="form-control form-control-color w-100">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Secondary Accent</label>
                        <input type="color" name="theme_secondary_color" id="themeSecondaryInput" value="{{ old('theme_secondary_color', $themeConfig['secondary']) }}" class="form-control form-control-color w-100">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Default Theme Mode</label>
                    <select name="theme_mode" class="form-select">
                        <option value="light" @selected(($themeConfig['mode'] ?? 'light') === 'light')>Light (Recommended White &amp; Light-Blue)</option>
                        <option value="system" @selected(($themeConfig['mode'] ?? '') === 'system')>Match Visitor Device</option>
                        <option value="dark" @selected(($themeConfig['mode'] ?? '') === 'dark')>Dark Mode</option>
                    </select>
                </div>

                <div>
                    <label class="form-label small fw-semibold">Footer Copyright Suffix</label>
                    <input type="text" name="footer_copyright" value="{{ old('footer_copyright', $settings['footer_copyright'] ?? 'All rights reserved.') }}" class="form-control">
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="mc-card p-4 mb-4">
                <h5 class="mb-1">Privacy Policy Content</h5>
                <p class="small text-muted mb-3">Use <code>## Section Heading</code> for section titles. Displayed on <code>/privacy-policy</code>.</p>
                <textarea name="privacy_policy_content" rows="9" class="form-control font-monospace small" required>{{ old('privacy_policy_content', $settings['privacy_policy_content'] ?? '') }}</textarea>
            </div>

            <div class="mc-card p-4 mb-4">
                <h5 class="mb-1">Terms and Conditions Content</h5>
                <p class="small text-muted mb-3">Use <code>## Section Heading</code> for section titles. Displayed on <code>/terms-and-conditions</code>.</p>
                <textarea name="terms_conditions_content" rows="9" class="form-control font-monospace small" required>{{ old('terms_conditions_content', $settings['terms_conditions_content'] ?? '') }}</textarea>
            </div>

            <button type="submit" class="btn mc-btn-primary px-4">
                <i class="bi bi-check-lg me-1"></i>Save Website Settings
            </button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.js-theme-preset').forEach((radio) => {
    radio.addEventListener('change', () => {
        if (radio.checked) {
            document.getElementById('themePrimaryInput').value = radio.dataset.primary;
            document.getElementById('themeSecondaryInput').value = radio.dataset.secondary;
        }
    });
});
</script>
@endpush
