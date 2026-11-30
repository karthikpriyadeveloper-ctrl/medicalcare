@extends('layouts.admin')

@section('title', 'Clinic & Website Settings - Medicare Admin')
@section('page-title', 'Clinic & Website Settings')

@push('styles')
<style>
    .mc-swatch-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(36px, 1fr));
        gap: 0.45rem;
    }

    .mc-swatch-btn {
        width: 36px;
        height: 36px;
        border-radius: 0.65rem;
        border: 2px solid rgba(15, 23, 42, 0.16);
        cursor: pointer;
        position: relative;
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .mc-swatch-btn:hover {
        transform: scale(1.1);
        z-index: 2;
    }

    .mc-swatch-btn.is-selected {
        border-color: var(--mc-navy);
        box-shadow: 0 0 0 3px rgba(var(--mc-primary-rgb, 11, 99, 206), 0.30);
        transform: scale(1.08);
    }

    .mc-swatch-btn.is-selected::after {
        content: "\F26E";
        font-family: "bootstrap-icons";
        font-size: 0.95rem;
        font-weight: 700;
        color: var(--swatch-check, #ffffff);
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.35);
    }

    .mc-preset-card {
        border: 1.5px solid var(--mc-border);
        border-radius: 0.9rem;
        padding: 0.7rem 0.85rem;
        background: var(--mc-surface);
        cursor: pointer;
        text-align: left;
        width: 100%;
        transition: border-color 0.18s ease, box-shadow 0.18s ease, transform 0.15s ease;
    }

    .mc-preset-card:hover {
        transform: translateY(-2px);
        border-color: var(--mc-primary);
    }

    .mc-preset-card.is-selected {
        border-color: var(--mc-primary);
        box-shadow: 0 0 0 3px rgba(var(--mc-primary-rgb, 11, 99, 206), 0.16);
        background: var(--mc-primary-soft);
    }

    .mc-mode-card {
        border: 1.5px solid var(--mc-border);
        border-radius: 0.9rem;
        padding: 0.9rem 1rem;
        cursor: pointer;
        background: var(--mc-surface);
        transition: border-color 0.18s ease, box-shadow 0.18s ease;
        display: block;
        height: 100%;
    }

    .mc-mode-radio:checked + .mc-mode-card {
        border-color: var(--mc-primary);
        box-shadow: 0 0 0 3px rgba(var(--mc-primary-rgb, 11, 99, 206), 0.16);
        background: var(--mc-primary-soft);
    }

    /* Live Theme Preview Canvas */
    .mc-theme-preview {
        border-radius: 1.15rem;
        border: 1px solid var(--mc-border);
        overflow: hidden;
        background: var(--pv-bg, #f6f9fc);
        color: var(--pv-text, #1e293b);
        transition: background 0.2s ease, color 0.2s ease;
    }

    .mc-theme-preview-nav {
        background: var(--pv-surface, #ffffff);
        border-bottom: 1px solid var(--pv-border, #e2e8f0);
        padding: 0.75rem 1rem;
    }

    .mc-theme-preview-hero {
        background: linear-gradient(135deg, var(--pv-hero-start, #eef6ff) 0%, var(--pv-surface, #ffffff) 55%, var(--pv-hero-end, #ecfdf8) 100%);
        padding: 1.1rem;
        border-bottom: 1px solid var(--pv-border, #e2e8f0);
    }

    .mc-theme-preview-card {
        background: var(--pv-surface, #ffffff);
        border: 1px solid var(--pv-border, #e2e8f0);
        border-radius: 0.85rem;
        padding: 0.9rem;
    }
</style>
@endpush

@section('content')
@php
    $activePrimary = old('theme_primary_color', $themeConfig['primary'] ?? \App\Services\ThemeService::DEFAULT_PRIMARY);
    $activeSecondary = old('theme_secondary_color', $themeConfig['secondary'] ?? \App\Services\ThemeService::DEFAULT_SECONDARY);
    $activePreset = old('theme_preset', $themeConfig['preset'] ?? \App\Services\ThemeService::DEFAULT_PRESET);
    $activeMode = old('theme_mode', $themeConfig['mode'] ?? \App\Services\ThemeService::DEFAULT_MODE);
@endphp

<div class="mc-card p-3 p-md-4" style="max-width: 1120px;">
    @if((! isset($clinicSettingsGroups) || $clinicSettingsGroups->isEmpty()) && $settings->isEmpty())
        <div class="alert alert-info mb-0">
            <i class="bi bi-info-circle me-2"></i>No settings have been initialized yet. Run pending migrations to seed baseline clinic and website settings.
        </div>
    @else
        <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <!-- 1. Clinic Logo & Branding -->
            <div class="mb-4 pb-4 border-bottom">
                <h5 class="fw-bold text-primary mb-3"><i class="bi bi-image me-2"></i>Clinic Logo &amp; Branding</h5>
                <div class="row g-3 align-items-center">
                    <div class="col-auto">
                        <div id="clinicLogoPreviewWrap" class="d-flex align-items-center justify-content-center border rounded-4 bg-light p-2 shadow-sm" style="width: 92px; height: 92px;">
                            @if(! empty($currentLogo))
                                <img id="clinicLogoPreviewImg" src="{{ $currentLogo }}" alt="Clinic Logo" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                            @else
                                <span id="clinicLogoDefaultBadge" class="mc-brand-icon" style="width: 56px; height: 56px; font-size: 1.7rem;">
                                    <i class="bi bi-hospital"></i>
                                </span>
                                <img id="clinicLogoPreviewImg" src="" alt="Clinic Logo Preview" class="d-none" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                            @endif
                        </div>
                    </div>
                    <div class="col">
                        <label for="clinicLogoInput" class="form-label fw-semibold small mb-1">Upload / Change Clinic Logo</label>
                        <input type="file"
                               id="clinicLogoInput"
                               name="clinic_logo"
                               accept="image/png,image/jpeg,image/webp"
                               class="form-control @error('clinic_logo') is-invalid @enderror">
                        @error('clinic_logo')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text small">
                            PNG, JPG, or WebP (max 2 MB). Automatically resized and displayed across the website, all staff panels, printed prescriptions, and invoices.
                        </div>
                        @if(! empty($currentLogo))
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="remove_clinic_logo" value="1" id="removeClinicLogo">
                                <label class="form-check-label small text-danger fw-semibold" for="removeClinicLogo">
                                    Remove current logo and restore default icon
                                </label>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- 2. Complete Theme Customization (Color Picker, Presets, Light/Dark/System Mode & Live Preview) -->
            <div class="mb-4 pb-4 border-bottom" id="themeCustomizationSection">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h5 class="fw-bold text-primary mb-1"><i class="bi bi-palette2 me-2"></i>Theme Customization</h5>
                        <p class="small text-muted mb-0">Customize your clinic's primary &amp; secondary brand colors and default Light/Dark appearance mode. Settings are saved per clinic and persist across deployments.</p>
                    </div>
                    <button type="button" id="resetThemeDefaultBtn" class="btn btn-sm btn-outline-secondary rounded-3">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Default Theme
                    </button>
                </div>

                <input type="hidden" name="theme_preset" id="themePresetInput" value="{{ $activePreset }}">

                <!-- Preset Color Palettes -->
                <div class="mb-4">
                    <label class="form-label fw-bold small text-uppercase text-muted mb-2">Preset Healthcare Palettes</label>
                    <div class="row g-2">
                        @foreach($themePresets as $presetKey => $preset)
                            <div class="col-6 col-md-4 col-lg-3">
                                <button type="button"
                                        class="mc-preset-card {{ $activePreset === $presetKey ? 'is-selected' : '' }}"
                                        data-preset-key="{{ $presetKey }}"
                                        data-preset-primary="{{ $preset['primary'] }}"
                                        data-preset-secondary="{{ $preset['secondary'] }}">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="rounded-circle border" style="width: 18px; height: 18px; background: {{ $preset['primary'] }}; display: inline-block;"></span>
                                        <span class="rounded-circle border" style="width: 18px; height: 18px; background: {{ $preset['secondary'] }}; display: inline-block;"></span>
                                        <span class="fw-bold small text-truncate">{{ $preset['name'] }}</span>
                                    </div>
                                    <div class="text-muted" style="font-size: 0.72rem; line-height: 1.3;">{{ $preset['description'] }}</div>
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="row g-4">
                    <!-- Color Swatches & HEX Pickers -->
                    <div class="col-lg-7">
                        <!-- Primary Color Picker -->
                        <div class="p-3 rounded-4 border mb-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <div>
                                    <label for="themePrimaryHex" class="form-label fw-bold small mb-0">Primary Brand Color</label>
                                    <div class="text-muted" style="font-size: 0.76rem;">Buttons, navigation highlights, headings &amp; primary actions</div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <input type="color"
                                           id="themePrimaryPicker"
                                           value="{{ $activePrimary }}"
                                           aria-label="Pick custom primary color"
                                           class="form-control form-control-color p-1"
                                           style="width: 44px; height: 36px;">
                                    <input type="text"
                                           id="themePrimaryHex"
                                           name="theme_primary_color"
                                           value="{{ $activePrimary }}"
                                           maxlength="7"
                                           pattern="^#([0-9a-fA-F]{6}|[0-9a-fA-F]{3})$"
                                           class="form-control form-control-sm font-monospace @error('theme_primary_color') is-invalid @enderror"
                                           style="width: 96px;"
                                           placeholder="#0b63ce">
                                </div>
                            </div>
                            @error('theme_primary_color')
                                <div class="text-danger small mb-2">{{ $message }}</div>
                            @enderror
                            <div class="mc-swatch-grid mt-2" data-swatch-group="primary">
                                @foreach($themeSwatches as $swatch)
                                    @php
                                        $isLightSwatch = \App\Services\ThemeService::contrastTextHex($swatch['hex']) === '#0f172a';
                                    @endphp
                                    <button type="button"
                                            class="mc-swatch-btn {{ strtolower($activePrimary) === strtolower($swatch['hex']) ? 'is-selected' : '' }}"
                                            style="background-color: {{ $swatch['hex'] }}; --swatch-check: {{ $isLightSwatch ? '#0f172a' : '#ffffff' }};"
                                            data-swatch-target="primary"
                                            data-swatch-hex="{{ $swatch['hex'] }}"
                                            title="{{ $swatch['name'] }} ({{ $swatch['hex'] }})"
                                            aria-label="Primary color {{ $swatch['name'] }}">
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- Secondary Color Picker -->
                        <div class="p-3 rounded-4 border mb-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <div>
                                    <label for="themeSecondaryHex" class="form-label fw-bold small mb-0">Secondary Accent Color</label>
                                    <div class="text-muted" style="font-size: 0.76rem;">Mint/teal gradients, eyebrow pills, badges &amp; secondary accents</div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <input type="color"
                                           id="themeSecondaryPicker"
                                           value="{{ $activeSecondary }}"
                                           aria-label="Pick custom secondary color"
                                           class="form-control form-control-color p-1"
                                           style="width: 44px; height: 36px;">
                                    <input type="text"
                                           id="themeSecondaryHex"
                                           name="theme_secondary_color"
                                           value="{{ $activeSecondary }}"
                                           maxlength="7"
                                           pattern="^#([0-9a-fA-F]{6}|[0-9a-fA-F]{3})$"
                                           class="form-control form-control-sm font-monospace @error('theme_secondary_color') is-invalid @enderror"
                                           style="width: 96px;"
                                           placeholder="#0ea5a4">
                                </div>
                            </div>
                            @error('theme_secondary_color')
                                <div class="text-danger small mb-2">{{ $message }}</div>
                            @enderror
                            <div class="mc-swatch-grid mt-2" data-swatch-group="secondary">
                                @foreach($themeSwatches as $swatch)
                                    @php
                                        $isLightSwatch = \App\Services\ThemeService::contrastTextHex($swatch['hex']) === '#0f172a';
                                    @endphp
                                    <button type="button"
                                            class="mc-swatch-btn {{ strtolower($activeSecondary) === strtolower($swatch['hex']) ? 'is-selected' : '' }}"
                                            style="background-color: {{ $swatch['hex'] }}; --swatch-check: {{ $isLightSwatch ? '#0f172a' : '#ffffff' }};"
                                            data-swatch-target="secondary"
                                            data-swatch-hex="{{ $swatch['hex'] }}"
                                            title="{{ $swatch['name'] }} ({{ $swatch['hex'] }})"
                                            aria-label="Secondary color {{ $swatch['name'] }}">
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- Default Appearance Mode -->
                        <div class="p-3 rounded-4 border">
                            <label class="form-label fw-bold small mb-2">Default Appearance Mode (Light / Dark / System)</label>
                            <div class="row g-2">
                                <div class="col-sm-4">
                                    <input type="radio" class="btn-check mc-mode-radio" name="theme_mode" id="themeModeLight" value="light" @checked($activeMode === 'light')>
                                    <label class="mc-mode-card" for="themeModeLight">
                                        <div class="fw-bold small mb-1"><i class="bi bi-sun-fill text-warning me-1"></i>Light Mode</div>
                                        <div class="text-muted" style="font-size: 0.74rem;">Clean white &amp; pastel healthcare look</div>
                                    </label>
                                </div>
                                <div class="col-sm-4">
                                    <input type="radio" class="btn-check mc-mode-radio" name="theme_mode" id="themeModeDark" value="dark" @checked($activeMode === 'dark')>
                                    <label class="mc-mode-card" for="themeModeDark">
                                        <div class="fw-bold small mb-1"><i class="bi bi-moon-stars-fill text-info me-1"></i>Dark Mode</div>
                                        <div class="text-muted" style="font-size: 0.74rem;">Low-glare dark slate for night shifts</div>
                                    </label>
                                </div>
                                <div class="col-sm-4">
                                    <input type="radio" class="btn-check mc-mode-radio" name="theme_mode" id="themeModeSystem" value="system" @checked($activeMode === 'system')>
                                    <label class="mc-mode-card" for="themeModeSystem">
                                        <div class="fw-bold small mb-1"><i class="bi bi-circle-half text-primary me-1"></i>System Default</div>
                                        <div class="text-muted" style="font-size: 0.74rem;">Matches each visitor's OS theme</div>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Live Real-Time Preview -->
                    <div class="col-lg-5">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold small text-uppercase text-muted"><i class="bi bi-eye me-1"></i>Live Theme Preview</span>
                            <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill small" id="previewModeBadge">{{ ucfirst($activeMode) }} Mode</span>
                        </div>

                        <div id="themeLivePreview" class="mc-theme-preview shadow-sm">
                            <!-- Mini Nav -->
                            <div class="mc-theme-preview-nav d-flex justify-content-between align-items-center gap-2">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <span id="pvLogoBadge" class="rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 28px; height: 28px;">
                                        <i class="bi bi-hospital" style="font-size: 0.85rem;"></i>
                                    </span>
                                    <span class="fw-bold small text-truncate">{{ $clinicSettings['clinic_name'] ?? 'Medicare Clinic' }}</span>
                                </div>
                                <span id="pvNavBtn" class="badge rounded-3 px-2 py-1 fw-semibold">Book Visit</span>
                            </div>

                            <!-- Mini Hero -->
                            <div class="mc-theme-preview-hero">
                                <span id="pvPill" class="badge rounded-pill px-2 py-1 mb-2" style="font-size: 0.7rem;">
                                    <i class="bi bi-heart-pulse-fill me-1"></i>Accepting Patients
                                </span>
                                <div class="fw-bold mb-1" style="font-size: 1rem;">Your Health, Our Priority.</div>
                                <div class="opacity-75 mb-3" style="font-size: 0.76rem;">
                                    Preview buttons, cards, badges, forms &amp; table contrast before applying.
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <span id="pvPrimaryBtn" class="btn btn-sm rounded-3 fw-semibold px-3">Book Appointment</span>
                                    <span id="pvSecondaryBtn" class="btn btn-sm rounded-3 fw-semibold px-3">Explore Doctors</span>
                                </div>
                            </div>

                            <!-- Mini Dashboard Card + Table + Input -->
                            <div class="p-3 d-grid gap-2">
                                <div class="mc-theme-preview-card d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="opacity-75" style="font-size: 0.7rem;">Today's Consultations</div>
                                        <div class="fw-bold fs-5">24</div>
                                    </div>
                                    <span id="pvStatIcon" class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                        <i class="bi bi-calendar2-check"></i>
                                    </span>
                                </div>

                                <div class="mc-theme-preview-card">
                                    <div class="d-flex justify-content-between align-items-center pb-2 mb-2" style="border-bottom: 1px solid var(--pv-border, #e2e8f0); font-size: 0.74rem;">
                                        <span class="fw-bold">Dr. Meera Nair</span>
                                        <span id="pvAccentBadge" class="badge rounded-pill">Confirmed</span>
                                    </div>
                                    <input type="text" class="form-control form-control-sm" value="Sample readable form input" readonly style="background: var(--pv-input-bg, #ffffff); color: var(--pv-text, #1e293b); border-color: var(--pv-border, #cbd5e1);">
                                </div>
                            </div>
                        </div>

                        <div class="small text-muted mt-2">
                            <i class="bi bi-info-circle me-1"></i>Click <strong>Save Settings</strong> below to apply these colors across the public website and all clinic panels.
                        </div>
                    </div>
                </div>
            </div>

            @if(isset($clinicSettingsGroups) && $clinicSettingsGroups->isNotEmpty())
                <h5 class="fw-bold text-primary mb-3"><i class="bi bi-hospital me-2"></i>Clinic Operational Settings</h5>
                @foreach($clinicSettingsGroups as $group => $items)
                    <h6 class="text-uppercase text-muted small fw-bold mt-3 mb-3 border-bottom pb-2">{{ ucfirst($group) }}</h6>
                    <div class="row g-3 mb-4">
                        @foreach($items as $setting)
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">{{ $setting->label ?? $setting->key }}</label>
                                @if($setting->type === 'textarea')
                                    <textarea name="clinic_settings[{{ $setting->key }}]" rows="2" class="form-control">{{ old('clinic_settings.'.$setting->key, $setting->value) }}</textarea>
                                @elseif($setting->is_secret)
                                    <x-password-input
                                        name="clinic_settings[{{ $setting->key }}]"
                                        :value="old('clinic_settings.'.$setting->key, $setting->value)"
                                        autocomplete="off"
                                        :show-error="false"
                                    />
                                @else
                                    <input type="{{ $setting->type === 'number' ? 'number' : ($setting->type === 'email' ? 'email' : 'text') }}"
                                           @if($setting->type === 'number') step="any" @endif
                                           name="clinic_settings[{{ $setting->key }}]"
                                           value="{{ old('clinic_settings.'.$setting->key, $setting->value) }}"
                                           class="form-control">
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endforeach
                <hr class="my-4">
            @endif

            @if($settings->isNotEmpty())
                <h5 class="fw-bold text-primary mb-3"><i class="bi bi-globe me-2"></i>Public Website &amp; Storefront Settings</h5>
                @foreach($settings as $group => $items)
                    <h6 class="text-uppercase text-muted small fw-bold mt-3 mb-3 border-bottom pb-2">{{ ucfirst($group) }} Settings</h6>
                    <div class="row g-3 mb-4">
                        @foreach($items as $setting)
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">{{ $setting->label ?? $setting->key }}</label>
                                @if($setting->type === 'textarea')
                                    <textarea name="settings[{{ $setting->key }}]" rows="2" class="form-control">{{ old('settings.'.$setting->key, $setting->value) }}</textarea>
                                @else
                                    <input type="{{ $setting->type === 'number' ? 'number' : ($setting->type === 'email' ? 'email' : 'text') }}"
                                           @if($setting->type === 'number') step="any" @endif
                                           name="settings[{{ $setting->key }}]"
                                           value="{{ old('settings.'.$setting->key, $setting->value) }}"
                                           class="form-control">
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endforeach
            @endif

            <button type="submit" class="btn mc-btn-primary px-4">
                <i class="bi bi-save me-2"></i>Save Settings
            </button>
        </form>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    // 1. Logo Preview
    const logoInput = document.getElementById('clinicLogoInput');
    const previewImg = document.getElementById('clinicLogoPreviewImg');
    const defaultBadge = document.getElementById('clinicLogoDefaultBadge');
    const removeCheckbox = document.getElementById('removeClinicLogo');

    if (logoInput && previewImg) {
        logoInput.addEventListener('change', () => {
            const file = logoInput.files && logoInput.files[0];
            if (!file) return;
            if (removeCheckbox) removeCheckbox.checked = false;
            const reader = new FileReader();
            reader.onload = (event) => {
                previewImg.src = event.target?.result || '';
                previewImg.classList.remove('d-none');
                if (defaultBadge) defaultBadge.classList.add('d-none');
            };
            reader.readAsDataURL(file);
        });
    }

    // 2. Theme Customization Live Preview & Controls
    const primaryPicker = document.getElementById('themePrimaryPicker');
    const primaryHex = document.getElementById('themePrimaryHex');
    const secondaryPicker = document.getElementById('themeSecondaryPicker');
    const secondaryHex = document.getElementById('themeSecondaryHex');
    const presetInput = document.getElementById('themePresetInput');
    const resetBtn = document.getElementById('resetThemeDefaultBtn');
    const previewEl = document.getElementById('themeLivePreview');
    const previewModeBadge = document.getElementById('previewModeBadge');

    const pvLogoBadge = document.getElementById('pvLogoBadge');
    const pvNavBtn = document.getElementById('pvNavBtn');
    const pvPill = document.getElementById('pvPill');
    const pvPrimaryBtn = document.getElementById('pvPrimaryBtn');
    const pvSecondaryBtn = document.getElementById('pvSecondaryBtn');
    const pvStatIcon = document.getElementById('pvStatIcon');
    const pvAccentBadge = document.getElementById('pvAccentBadge');

    const normalizeHex = (val, fallback) => {
        const clean = (val || '').trim().toLowerCase();
        if (/^#[0-9a-f]{6}$/.test(clean)) return clean;
        if (/^#[0-9a-f]{3}$/.test(clean)) {
            return '#' + clean[1] + clean[1] + clean[2] + clean[2] + clean[3] + clean[3];
        }
        return fallback;
    };

    const hexToRgb = (hex) => {
        const c = normalizeHex(hex, '#0b63ce').slice(1);
        return [parseInt(c.slice(0, 2), 16), parseInt(c.slice(2, 4), 16), parseInt(c.slice(4, 6), 16)];
    };

    const contrastOn = (hex) => {
        const [r, g, b] = hexToRgb(hex);
        const lin = (v) => {
            const s = v / 255;
            return s <= 0.03928 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4);
        };
        const lum = 0.2126 * lin(r) + 0.7152 * lin(g) + 0.0722 * lin(b);
        return lum > 0.48 ? '#0f172a' : '#ffffff';
    };

    const getSelectedMode = () => {
        const checked = document.querySelector('input[name="theme_mode"]:checked');
        return checked ? checked.value : 'light';
    };

    const syncSwatches = (target, hex) => {
        const norm = normalizeHex(hex, '#0b63ce');
        document.querySelectorAll(`[data-swatch-target="${target}"]`).forEach((btn) => {
            btn.classList.toggle('is-selected', (btn.dataset.swatchHex || '').toLowerCase() === norm);
        });
    };

    const syncPresets = (presetKey) => {
        if (presetInput) presetInput.value = presetKey;
        document.querySelectorAll('[data-preset-key]').forEach((card) => {
            card.classList.toggle('is-selected', card.dataset.presetKey === presetKey);
        });
    };

    const renderPreview = () => {
        if (!previewEl) return;
        const primary = normalizeHex(primaryHex?.value, '#0b63ce');
        const secondary = normalizeHex(secondaryHex?.value, '#0ea5a4');
        const [pr, pg, pb] = hexToRgb(primary);
        const [sr, sg, sb] = hexToRgb(secondary);
        const onPrimary = contrastOn(primary);
        const onSecondary = contrastOn(secondary);

        const mode = getSelectedMode();
        const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        const isDark = mode === 'dark' || (mode === 'system' && prefersDark);

        if (previewModeBadge) {
            previewModeBadge.textContent = mode === 'system' ? `System (${isDark ? 'Dark' : 'Light'})` : `${mode.charAt(0).toUpperCase() + mode.slice(1)} Mode`;
        }

        previewEl.style.setProperty('--pv-bg', isDark ? '#0b1522' : '#f6f9fc');
        previewEl.style.setProperty('--pv-surface', isDark ? '#132235' : '#ffffff');
        previewEl.style.setProperty('--pv-border', isDark ? '#243a54' : '#e2ecf5');
        previewEl.style.setProperty('--pv-text', isDark ? '#f1f5f9' : '#1e293b');
        previewEl.style.setProperty('--pv-input-bg', isDark ? '#0f1c2e' : '#ffffff');
        previewEl.style.setProperty('--pv-hero-start', isDark ? `rgba(${pr},${pg},${pb},0.22)` : `rgba(${pr},${pg},${pb},0.10)`);
        previewEl.style.setProperty('--pv-hero-end', isDark ? `rgba(${sr},${sg},${sb},0.22)` : `rgba(${sr},${sg},${sb},0.12)`);

        const primaryBorder = onPrimary === '#0f172a' ? '1px solid #cbd5e1' : 'none';
        const secondaryBorder = onSecondary === '#0f172a' ? '1px solid #cbd5e1' : 'none';

        if (pvLogoBadge) {
            pvLogoBadge.style.background = `linear-gradient(135deg, ${primary}, ${secondary})`;
            pvLogoBadge.style.color = onPrimary;
        }
        if (pvNavBtn) {
            pvNavBtn.style.background = primary;
            pvNavBtn.style.color = onPrimary;
            pvNavBtn.style.border = primaryBorder;
        }
        if (pvPill) {
            pvPill.style.background = `rgba(${sr},${sg},${sb},0.18)`;
            pvPill.style.color = isDark ? '#e2e8f0' : secondary;
            pvPill.style.border = `1px solid rgba(${sr},${sg},${sb},0.35)`;
        }
        if (pvPrimaryBtn) {
            pvPrimaryBtn.style.background = primary;
            pvPrimaryBtn.style.color = onPrimary;
            pvPrimaryBtn.style.border = primaryBorder;
        }
        if (pvSecondaryBtn) {
            pvSecondaryBtn.style.background = secondary;
            pvSecondaryBtn.style.color = onSecondary;
            pvSecondaryBtn.style.border = secondaryBorder;
        }
        if (pvStatIcon) {
            pvStatIcon.style.background = `rgba(${pr},${pg},${pb},0.16)`;
            pvStatIcon.style.color = primary;
        }
        if (pvAccentBadge) {
            pvAccentBadge.style.background = secondary;
            pvAccentBadge.style.color = onSecondary;
        }
    };

    const applyPrimary = (hex, markCustom = true) => {
        const norm = normalizeHex(hex, '#0b63ce');
        if (primaryPicker) primaryPicker.value = norm;
        if (primaryHex) primaryHex.value = norm;
        syncSwatches('primary', norm);
        if (markCustom) syncPresets('custom');
        renderPreview();
    };

    const applySecondary = (hex, markCustom = true) => {
        const norm = normalizeHex(hex, '#0ea5a4');
        if (secondaryPicker) secondaryPicker.value = norm;
        if (secondaryHex) secondaryHex.value = norm;
        syncSwatches('secondary', norm);
        if (markCustom) syncPresets('custom');
        renderPreview();
    };

    primaryPicker?.addEventListener('input', () => applyPrimary(primaryPicker.value, true));
    primaryHex?.addEventListener('input', () => {
        if (/^#([0-9a-fA-F]{6}|[0-9a-fA-F]{3})$/.test(primaryHex.value.trim())) {
            applyPrimary(primaryHex.value, true);
        }
    });

    secondaryPicker?.addEventListener('input', () => applySecondary(secondaryPicker.value, true));
    secondaryHex?.addEventListener('input', () => {
        if (/^#([0-9a-fA-F]{6}|[0-9a-fA-F]{3})$/.test(secondaryHex.value.trim())) {
            applySecondary(secondaryHex.value, true);
        }
    });

    document.querySelectorAll('[data-swatch-target]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (btn.dataset.swatchTarget === 'primary') {
                applyPrimary(btn.dataset.swatchHex, true);
            } else {
                applySecondary(btn.dataset.swatchHex, true);
            }
        });
    });

    document.querySelectorAll('[data-preset-key]').forEach((card) => {
        card.addEventListener('click', () => {
            applyPrimary(card.dataset.presetPrimary, false);
            applySecondary(card.dataset.presetSecondary, false);
            syncPresets(card.dataset.presetKey);
        });
    });

    document.querySelectorAll('input[name="theme_mode"]').forEach((radio) => {
        radio.addEventListener('change', renderPreview);
    });

    resetBtn?.addEventListener('click', () => {
        applyPrimary('#0b63ce', false);
        applySecondary('#0ea5a4', false);
        syncPresets('medicare_sky');
        const lightRadio = document.getElementById('themeModeLight');
        if (lightRadio) lightRadio.checked = true;
        renderPreview();
    });

    renderPreview();
});
</script>
@endpush
