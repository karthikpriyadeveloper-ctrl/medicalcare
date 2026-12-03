@extends('layouts.admin')

@section('title', 'Clinic Information - Admin Panel')
@section('page-title', 'Clinic Information')

@section('content')
<form action="{{ route('admin.clinic-info.update') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="mc-card p-4">
                <h5 class="mb-1">Identity &amp; Branding</h5>
                <p class="small text-muted mb-4">Changes saved here automatically update the header, footer, and clinic profile across the public website.</p>

                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Clinic Name <span class="text-danger">*</span></label>
                        <input type="text" name="clinic_name" value="{{ old('clinic_name', $settings['clinic_name'] ?? '') }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Currency Symbol</label>
                        <input type="text" name="currency_symbol" value="{{ old('currency_symbol', $settings['currency_symbol'] ?? '₹') }}" class="form-control" maxlength="10">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Clinic Tagline</label>
                        <input type="text" name="clinic_tagline" value="{{ old('clinic_tagline', $settings['clinic_tagline'] ?? '') }}" class="form-control" placeholder="e.g. Trusted Multi-Specialty Care for Every Generation">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Established Year</label>
                        <input type="text" name="clinic_established_year" value="{{ old('clinic_established_year', $settings['clinic_established_year'] ?? '') }}" class="form-control" placeholder="e.g. 2008">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Accreditation / Registration Info</label>
                        <input type="text" name="clinic_registration_no" value="{{ old('clinic_registration_no', $settings['clinic_registration_no'] ?? '') }}" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Footer Description</label>
                        <textarea name="clinic_footer_about" rows="4" class="form-control">{{ old('clinic_footer_about', $settings['clinic_footer_about'] ?? '') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="mc-card p-4">
                <h5 class="mb-3">Clinic Logo</h5>
                @php($logoUrl = \App\Services\MediaStorageService::resolveOptionalUrl($settings['clinic_logo'] ?? null))
                <div class="text-center p-4 rounded-3 border bg-light-subtle mb-3">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="Clinic Logo" style="max-height: 96px; max-width: 100%; object-fit: contain;">
                    @else
                        <x-clinic-logo :size="64" />
                        <div class="small text-muted mt-2">Using default clinic icon</div>
                    @endif
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Upload New Logo</label>
                    <input type="file" name="clinic_logo" accept="image/png,image/jpeg,image/webp" class="form-control">
                    <div class="form-text">PNG, JPG, or WebP up to 3 MB. Automatically optimized and stored safely in the database.</div>
                </div>

                @if($logoUrl)
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="remove_clinic_logo" value="1" id="removeClinicLogo">
                        <label class="form-check-label small text-danger" for="removeClinicLogo">Remove current logo</label>
                    </div>
                @endif

                <button type="submit" class="btn mc-btn-primary w-100">
                    <i class="bi bi-check-lg me-1"></i>Save Clinic Information
                </button>
            </div>
        </div>
    </div>
</form>
@endsection
