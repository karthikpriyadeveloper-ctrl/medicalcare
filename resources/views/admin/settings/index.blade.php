@extends('layouts.admin')

@section('title', 'Clinic & Website Settings - Medicare Admin')
@section('page-title', 'Clinic & Website Settings')

@section('content')
<div class="mc-card p-4" style="max-width: 1040px;">
    @if((! isset($clinicSettingsGroups) || $clinicSettingsGroups->isEmpty()) && $settings->isEmpty())
        <div class="alert alert-info mb-0">
            <i class="bi bi-info-circle me-2"></i>No settings have been initialized yet. Run pending migrations to seed baseline clinic and website settings.
        </div>
    @else
        <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <!-- Clinic Logo & Branding -->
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
                                    <input type="password"
                                           name="clinic_settings[{{ $setting->key }}]"
                                           value="{{ old('clinic_settings.'.$setting->key, $setting->value) }}"
                                           autocomplete="off"
                                           class="form-control">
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
    const logoInput = document.getElementById('clinicLogoInput');
    const previewImg = document.getElementById('clinicLogoPreviewImg');
    const defaultBadge = document.getElementById('clinicLogoDefaultBadge');
    const removeCheckbox = document.getElementById('removeClinicLogo');

    if (logoInput && previewImg) {
        logoInput.addEventListener('change', () => {
            const file = logoInput.files && logoInput.files[0];
            if (!file) {
                return;
            }
            if (removeCheckbox) {
                removeCheckbox.checked = false;
            }
            const reader = new FileReader();
            reader.onload = (event) => {
                previewImg.src = event.target?.result || '';
                previewImg.classList.remove('d-none');
                if (defaultBadge) {
                    defaultBadge.classList.add('d-none');
                }
            };
            reader.readAsDataURL(file);
        });
    }
});
</script>
@endpush
