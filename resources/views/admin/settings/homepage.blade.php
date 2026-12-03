@extends('layouts.admin')

@section('title', 'Home Page Management - Admin Panel')
@section('page-title', 'Home Page Management')

@section('content')
<form action="{{ route('admin.homepage.update') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="mc-card p-4 mb-4">
                <h5 class="mb-3">Hero Banner Content</h5>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Top Badge Text</label>
                        <input type="text" name="home_hero_badge" value="{{ old('home_hero_badge', $settings['home_hero_badge'] ?? '') }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Primary CTA Button Label</label>
                        <input type="text" name="home_hero_cta_text" value="{{ old('home_hero_cta_text', $settings['home_hero_cta_text'] ?? '') }}" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Hero Headline <span class="text-danger">*</span></label>
                        <input type="text" name="hero_headline" value="{{ old('hero_headline', $settings['hero_headline'] ?? '') }}" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Hero Subheadline</label>
                        <textarea name="hero_subheadline" rows="3" class="form-control">{{ old('hero_subheadline', $settings['hero_subheadline'] ?? '') }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Secondary CTA Button Label</label>
                        <input type="text" name="home_hero_secondary_cta_text" value="{{ old('home_hero_secondary_cta_text', $settings['home_hero_secondary_cta_text'] ?? '') }}" class="form-control">
                    </div>
                </div>
            </div>

            <div class="mc-card p-4 mb-4">
                <h5 class="mb-3">Clinic Highlight Statistics</h5>
                <div class="row g-3">
                    @foreach([
                        ['val' => 'stat_patients', 'lbl' => 'stat_patients_label', 'name' => 'Stat 1'],
                        ['val' => 'stat_doctors', 'lbl' => 'stat_doctors_label', 'name' => 'Stat 2'],
                        ['val' => 'stat_years', 'lbl' => 'stat_years_label', 'name' => 'Stat 3'],
                        ['val' => 'stat_satisfaction', 'lbl' => 'stat_satisfaction_label', 'name' => 'Stat 4'],
                    ] as $stat)
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">{{ $stat['name'] }} Value</label>
                            <input type="text" name="{{ $stat['val'] }}" value="{{ old($stat['val'], $settings[$stat['val']] ?? '') }}" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">{{ $stat['name'] }} Label</label>
                            <input type="text" name="{{ $stat['lbl'] }}" value="{{ old($stat['lbl'], $settings[$stat['lbl']] ?? '') }}" class="form-control">
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mc-card p-4">
                <h5 class="mb-3">Homepage Section Visibility &amp; Headings</h5>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="home_show_departments" value="1" id="showDepts" @checked(($settings['home_show_departments'] ?? '1') === '1')>
                            <label class="form-check-label fw-semibold" for="showDepts">Show Departments Section</label>
                        </div>
                        <input type="text" name="home_departments_title" value="{{ old('home_departments_title', $settings['home_departments_title'] ?? '') }}" class="form-control mb-2" placeholder="Section title">
                        <input type="text" name="home_departments_subtitle" value="{{ old('home_departments_subtitle', $settings['home_departments_subtitle'] ?? '') }}" class="form-control form-control-sm" placeholder="Section subtitle">
                    </div>

                    <div class="col-md-6">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="home_show_services" value="1" id="showServices" @checked(($settings['home_show_services'] ?? '1') === '1')>
                            <label class="form-check-label fw-semibold" for="showServices">Show Services Section</label>
                        </div>
                        <input type="text" name="home_services_title" value="{{ old('home_services_title', $settings['home_services_title'] ?? '') }}" class="form-control mb-2" placeholder="Section title">
                        <input type="text" name="home_services_subtitle" value="{{ old('home_services_subtitle', $settings['home_services_subtitle'] ?? '') }}" class="form-control form-control-sm" placeholder="Section subtitle">
                    </div>

                    <div class="col-md-6">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="home_show_doctors" value="1" id="showDoctors" @checked(($settings['home_show_doctors'] ?? '1') === '1')>
                            <label class="form-check-label fw-semibold" for="showDoctors">Show Doctors Section</label>
                        </div>
                        <input type="text" name="home_doctors_title" value="{{ old('home_doctors_title', $settings['home_doctors_title'] ?? '') }}" class="form-control mb-2" placeholder="Section title">
                        <input type="text" name="home_doctors_subtitle" value="{{ old('home_doctors_subtitle', $settings['home_doctors_subtitle'] ?? '') }}" class="form-control form-control-sm" placeholder="Section subtitle">
                    </div>

                    <div class="col-md-6">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="home_show_facilities" value="1" id="showFacilities" @checked(($settings['home_show_facilities'] ?? '1') === '1')>
                            <label class="form-check-label fw-semibold" for="showFacilities">Show Facilities Section</label>
                        </div>
                        <input type="text" name="home_facilities_title" value="{{ old('home_facilities_title', $settings['home_facilities_title'] ?? '') }}" class="form-control mb-2" placeholder="Section title">
                        <input type="text" name="home_facilities_subtitle" value="{{ old('home_facilities_subtitle', $settings['home_facilities_subtitle'] ?? '') }}" class="form-control form-control-sm" placeholder="Section subtitle">
                    </div>

                    <div class="col-md-6">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="home_show_gallery" value="1" id="showGallery" @checked(($settings['home_show_gallery'] ?? '1') === '1')>
                            <label class="form-check-label fw-semibold" for="showGallery">Show Gallery Section</label>
                        </div>
                        <input type="text" name="home_gallery_title" value="{{ old('home_gallery_title', $settings['home_gallery_title'] ?? '') }}" class="form-control" placeholder="Section title">
                    </div>

                    <div class="col-md-6">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="home_show_testimonials" value="1" id="showTestimonials" @checked(($settings['home_show_testimonials'] ?? '1') === '1')>
                            <label class="form-check-label fw-semibold" for="showTestimonials">Show Testimonials Section</label>
                        </div>
                        <input type="text" name="home_testimonials_title" value="{{ old('home_testimonials_title', $settings['home_testimonials_title'] ?? '') }}" class="form-control" placeholder="Section title">
                    </div>

                    <div class="col-12 pt-2 border-top">
                        <label class="form-label fw-semibold">Bottom Appointment CTA Banner Title</label>
                        <input type="text" name="home_cta_title" value="{{ old('home_cta_title', $settings['home_cta_title'] ?? '') }}" class="form-control mb-2">
                        <label class="form-label fw-semibold">Bottom Appointment CTA Banner Subtitle</label>
                        <textarea name="home_cta_subtitle" rows="2" class="form-control">{{ old('home_cta_subtitle', $settings['home_cta_subtitle'] ?? '') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="mc-card p-4 sticky-top" style="top: 90px;">
                <h5 class="mb-3">Hero Banner Image</h5>
                @php($heroImageUrl = \App\Services\MediaStorageService::resolveOptionalUrl($settings['home_hero_image'] ?? null))
                @if($heroImageUrl)
                    <img src="{{ $heroImageUrl }}" alt="Hero Banner" class="img-fluid rounded-3 border mb-3" style="max-height: 220px; width: 100%; object-fit: cover;">
                @else
                    <div class="p-4 text-center rounded-3 border bg-light-subtle mb-3 text-muted small">
                        <i class="bi bi-image fs-2 d-block mb-1"></i>
                        No custom hero photo uploaded yet (shows clinical showcase card by default).
                    </div>
                @endif

                <div class="mb-3">
                    <label class="form-label fw-semibold">Upload Hero Photo</label>
                    <input type="file" name="home_hero_image" accept="image/png,image/jpeg,image/webp" class="form-control">
                    <div class="form-text">Recommended 1200×800px JPG/PNG/WebP up to 4 MB.</div>
                </div>

                @if($heroImageUrl)
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="remove_hero_image" value="1" id="removeHeroImg">
                        <label class="form-check-label small text-danger" for="removeHeroImg">Remove hero banner image</label>
                    </div>
                @endif

                <button type="submit" class="btn mc-btn-primary w-100">
                    <i class="bi bi-check-lg me-1"></i>Save Home Page Changes
                </button>
            </div>
        </div>
    </div>
</form>
@endsection
