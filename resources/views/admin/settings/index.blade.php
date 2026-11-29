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
        <form action="{{ route('admin.settings.update') }}" method="POST">
            @csrf
            @method('PUT')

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
