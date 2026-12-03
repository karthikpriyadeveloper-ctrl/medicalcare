@extends('layouts.app')

@section('title', $clinicSettings['seo_home_title'] ?? ($clinicSettings['clinic_name'] ?? 'Medicare Clinic'))
@section('meta_description', $clinicSettings['seo_home_description'] ?? ($clinicSettings['seo_default_description'] ?? ''))

@section('content')
@php
    $heroImageUrl = \App\Services\MediaStorageService::resolveOptionalUrl($clinicSettings['home_hero_image'] ?? null);
@endphp

<!-- Modern White & Light-Blue Hospital Hero Banner -->
<section class="mc-clinic-hero py-5">
    <div class="container py-lg-4">
        <div class="row g-4 g-lg-5 align-items-center">
            <div class="col-lg-6">
                @if(! empty($clinicSettings['home_hero_badge']))
                    <span class="mc-hero-badge mb-3">
                        <i class="bi bi-patch-check-fill text-primary"></i>
                        {{ $clinicSettings['home_hero_badge'] }}
                    </span>
                @endif
                <h1 class="display-5 fw-extrabold mb-3">
                    {{ $clinicSettings['hero_headline'] ?? 'Compassionate Medical Care You Can Trust.' }}
                </h1>
                <p class="lead text-secondary mb-4">
                    {{ $clinicSettings['hero_subheadline'] ?? '' }}
                </p>

                <div class="d-flex flex-wrap gap-3 mb-4">
                    <a href="{{ route('appointments.create') }}" class="btn mc-btn-primary btn-lg px-4">
                        <i class="bi bi-calendar2-check me-2"></i>{{ $clinicSettings['home_hero_cta_text'] ?: 'Request Appointment' }}
                    </a>
                    <a href="{{ route('doctors.index') }}" class="btn btn-outline-primary btn-lg px-4 rounded-3 fw-semibold">
                        <i class="bi bi-person-badge me-2"></i>{{ $clinicSettings['home_hero_secondary_cta_text'] ?: 'Meet Our Doctors' }}
                    </a>
                </div>

                <!-- Quick Clinic Trust Row -->
                <div class="row g-3 pt-2">
                    <div class="col-6 col-sm-3">
                        <div class="p-3 rounded-3 bg-white border shadow-sm h-100">
                            <div class="fs-5 fw-extrabold text-primary">{{ $clinicSettings['stat_patients'] ?? '25,000+' }}</div>
                            <div class="small text-muted">{{ $clinicSettings['stat_patients_label'] ?? 'Patients Cared For' }}</div>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="p-3 rounded-3 bg-white border shadow-sm h-100">
                            <div class="fs-5 fw-extrabold text-primary">{{ $clinicSettings['stat_doctors'] ?? '20+' }}</div>
                            <div class="small text-muted">{{ $clinicSettings['stat_doctors_label'] ?? 'Specialist Doctors' }}</div>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="p-3 rounded-3 bg-white border shadow-sm h-100">
                            <div class="fs-5 fw-extrabold text-primary">{{ $clinicSettings['stat_years'] ?? '18+' }}</div>
                            <div class="small text-muted">{{ $clinicSettings['stat_years_label'] ?? 'Years of Care' }}</div>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="p-3 rounded-3 bg-white border shadow-sm h-100">
                            <div class="fs-5 fw-extrabold text-primary">{{ $clinicSettings['stat_satisfaction'] ?? '99%' }}</div>
                            <div class="small text-muted">{{ $clinicSettings['stat_satisfaction_label'] ?? 'Satisfaction' }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                @if($heroImageUrl)
                    <div class="mc-card overflow-hidden p-2 bg-white">
                        <img src="{{ $heroImageUrl }}" alt="{{ $clinicSettings['clinic_name'] ?? 'Medicare Clinic' }}" class="img-fluid rounded-4 w-100" style="max-height: 440px; object-fit: cover;">
                    </div>
                @else
                    <div class="mc-card p-4 p-md-5 bg-white">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <x-clinic-logo :size="56" />
                            <div>
                                <div class="fw-extrabold fs-5 mc-text-heading">{{ $clinicSettings['clinic_name'] ?? 'Medicare Clinic' }}</div>
                                <div class="small text-muted">{{ $clinicSettings['clinic_registration_no'] ?? $clinicSettings['clinic_tagline'] ?? '' }}</div>
                            </div>
                        </div>

                        <div class="d-grid gap-3 mb-4">
                            @if(! empty($clinicSettings['clinic_hours']))
                                <div class="d-flex gap-3 align-items-start p-3 rounded-3 bg-primary-subtle bg-opacity-50">
                                    <i class="bi bi-clock-fill text-primary fs-5"></i>
                                    <div>
                                        <div class="small fw-bold">Clinic Timings</div>
                                        <div class="small text-secondary">{{ $clinicSettings['clinic_hours'] }}</div>
                                    </div>
                                </div>
                            @endif
                            @if(! empty($clinicSettings['clinic_phone']))
                                <div class="d-flex gap-3 align-items-start p-3 rounded-3 bg-light border">
                                    <i class="bi bi-telephone-fill text-primary fs-5"></i>
                                    <div>
                                        <div class="small fw-bold">Reception &amp; Appointments</div>
                                        <div class="small text-secondary">{{ $clinicSettings['clinic_phone'] }}</div>
                                    </div>
                                </div>
                            @endif
                            @if(! empty($clinicSettings['clinic_address']))
                                <div class="d-flex gap-3 align-items-start p-3 rounded-3 bg-light border">
                                    <i class="bi bi-geo-alt-fill text-primary fs-5"></i>
                                    <div>
                                        <div class="small fw-bold">Clinic Location</div>
                                        <div class="small text-secondary">{{ $clinicSettings['clinic_address'] }}</div>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <a href="{{ route('appointments.create') }}" class="btn mc-btn-primary w-100 py-2">
                            Schedule Your Consultation <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

<!-- Departments Section -->
@if(($clinicSettings['home_show_departments'] ?? '1') === '1' && $departments->isNotEmpty())
<section class="mc-section-padding">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <span class="text-primary fw-bold text-uppercase small">Departments</span>
                <h2 class="mt-1 mb-1">{{ $clinicSettings['home_departments_title'] ?: 'Clinical Departments' }}</h2>
                <p class="text-muted mb-0">{{ $clinicSettings['home_departments_subtitle'] ?? '' }}</p>
            </div>
            <a href="{{ route('departments.index') }}" class="btn btn-outline-primary btn-sm rounded-3 fw-semibold">
                All Departments <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        <div class="row g-4">
            @foreach($departments as $dept)
                <div class="col-md-6 col-lg-4">
                    <div class="mc-card mc-card-hover p-4 h-100 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="mc-icon-box"><i class="bi {{ $dept->icon ?: 'bi-hospital' }}"></i></div>
                            <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill">{{ $dept->doctors_count }} {{ Str::plural('Doctor', $dept->doctors_count) }}</span>
                        </div>
                        <h5 class="mb-2">{{ $dept->name }}</h5>
                        <p class="small text-muted mb-3 flex-grow-1">{{ Str::limit($dept->description, 120) }}</p>
                        <a href="{{ route('departments.show', $dept->slug) }}" class="small fw-semibold text-primary text-decoration-none">
                            Explore Department <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- Services Section -->
@if(($clinicSettings['home_show_services'] ?? '1') === '1' && $services->isNotEmpty())
<section class="mc-section-padding bg-white border-top border-bottom">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <span class="text-primary fw-bold text-uppercase small">Medical Services</span>
                <h2 class="mt-1 mb-1">{{ $clinicSettings['home_services_title'] ?: 'Medical Services & Treatments' }}</h2>
                <p class="text-muted mb-0">{{ $clinicSettings['home_services_subtitle'] ?? '' }}</p>
            </div>
            <a href="{{ route('services.index') }}" class="btn btn-outline-primary btn-sm rounded-3 fw-semibold">
                View All Services <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        <div class="row g-4">
            @foreach($services as $service)
                <div class="col-md-6 col-lg-4">
                    <x-service-card :service="$service" />
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- Doctors Section -->
@if(($clinicSettings['home_show_doctors'] ?? '1') === '1' && $doctors->isNotEmpty())
<section class="mc-section-padding">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <span class="text-primary fw-bold text-uppercase small">Medical Team</span>
                <h2 class="mt-1 mb-1">{{ $clinicSettings['home_doctors_title'] ?: 'Our Experienced Doctors' }}</h2>
                <p class="text-muted mb-0">{{ $clinicSettings['home_doctors_subtitle'] ?? '' }}</p>
            </div>
            <a href="{{ route('doctors.index') }}" class="btn btn-outline-primary btn-sm rounded-3 fw-semibold">
                All Doctors <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        <div class="row g-4">
            @foreach($doctors as $doctor)
                <div class="col-md-6 col-lg-3">
                    <x-doctor-card :doctor="$doctor" />
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- Facilities Section -->
@if(($clinicSettings['home_show_facilities'] ?? '1') === '1' && $facilities->isNotEmpty())
<section class="mc-section-padding bg-white border-top border-bottom">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <span class="text-primary fw-bold text-uppercase small">Infrastructure</span>
                <h2 class="mt-1 mb-1">{{ $clinicSettings['home_facilities_title'] ?: 'Modern Clinic Facilities' }}</h2>
                <p class="text-muted mb-0">{{ $clinicSettings['home_facilities_subtitle'] ?? '' }}</p>
            </div>
            <a href="{{ route('facilities.index') }}" class="btn btn-outline-primary btn-sm rounded-3 fw-semibold">
                All Facilities <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        <div class="row g-4">
            @foreach($facilities as $facility)
                <div class="col-md-6 col-lg-3">
                    <div class="mc-card mc-card-hover h-100 overflow-hidden d-flex flex-column">
                        @if($facility->image)
                            <img src="{{ $facility->image_url }}" alt="{{ $facility->title }}" loading="lazy" style="width: 100%; height: 155px; object-fit: cover;">
                        @endif
                        <div class="p-4 d-flex flex-column flex-grow-1">
                            <div class="mc-icon-box mb-3"><i class="bi {{ $facility->icon ?: 'bi-building-check' }}"></i></div>
                            <h6 class="fw-bold mb-2">{{ $facility->title }}</h6>
                            <p class="small text-muted mb-0 flex-grow-1">{{ $facility->short_description }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- Gallery Preview -->
@if(($clinicSettings['home_show_gallery'] ?? '1') === '1' && $galleryItems->isNotEmpty())
<section class="mc-section-padding">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <span class="text-primary fw-bold text-uppercase small">Photo Tour</span>
                <h2 class="mt-1 mb-0">{{ $clinicSettings['home_gallery_title'] ?: 'Inside Our Clinic' }}</h2>
            </div>
            <a href="{{ route('gallery.index') }}" class="btn btn-outline-primary btn-sm rounded-3 fw-semibold">
                Open Gallery <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        <div class="row g-3">
            @foreach($galleryItems as $item)
                <div class="col-6 col-md-4">
                    <a href="{{ route('gallery.index') }}" class="mc-card mc-card-hover d-block overflow-hidden text-decoration-none">
                        <img src="{{ $item->image_url }}" alt="{{ $item->alt_text ?: $item->title }}" loading="lazy" style="width: 100%; height: 210px; object-fit: cover;">
                        <div class="p-3">
                            <div class="fw-semibold small mc-text-heading text-truncate">{{ $item->title }}</div>
                            @if($item->category)
                                <div class="small text-muted">{{ $item->category }}</div>
                            @endif
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- Testimonials Section -->
@if(($clinicSettings['home_show_testimonials'] ?? '1') === '1' && $testimonials->isNotEmpty())
<section class="mc-section-padding bg-white border-top">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <span class="text-primary fw-bold text-uppercase small">Patient Stories</span>
                <h2 class="mt-1 mb-0">{{ $clinicSettings['home_testimonials_title'] ?: 'What Our Patients Say' }}</h2>
            </div>
            <a href="{{ route('testimonials.index') }}" class="btn btn-outline-primary btn-sm rounded-3 fw-semibold">
                All Testimonials <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        <div class="row g-4">
            @foreach($testimonials as $testimonial)
                <div class="col-md-6 col-lg-3">
                    <div class="mc-card p-4 h-100 d-flex flex-column">
                        <div class="text-warning small mb-2">
                            @for($i = 1; $i <= 5; $i++)
                                <i class="bi {{ $i <= $testimonial->rating ? 'bi-star-fill' : 'bi-star' }}"></i>
                            @endfor
                        </div>
                        <p class="small text-secondary flex-grow-1 mb-3">"{{ $testimonial->message }}"</p>
                        <div class="d-flex align-items-center gap-2 pt-2 border-top">
                            @if($testimonial->avatar_url)
                                <img src="{{ $testimonial->avatar_url }}" alt="{{ $testimonial->patient_name }}" class="rounded-circle border" style="width: 38px; height: 38px; object-fit: cover;">
                            @else
                                <span class="rounded-circle bg-primary-subtle text-primary fw-bold d-inline-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                    {{ strtoupper(substr($testimonial->patient_name, 0, 1)) }}
                                </span>
                            @endif
                            <div class="min-w-0">
                                <div class="fw-bold small text-truncate">{{ $testimonial->patient_name }}</div>
                                @if($testimonial->patient_title)
                                    <div class="small text-muted text-truncate">{{ $testimonial->patient_title }}</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- Appointment CTA Banner -->
<section class="py-5">
    <div class="container">
        <div class="mc-cta-banner p-4 p-md-5 rounded-4 text-white d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-4">
            <div>
                <h2 class="text-white mb-2">{{ $clinicSettings['home_cta_title'] ?: 'Need a Medical Consultation?' }}</h2>
                <p class="text-white text-opacity-75 mb-0">{{ $clinicSettings['home_cta_subtitle'] ?? '' }}</p>
            </div>
            <div class="d-flex flex-wrap gap-3 flex-shrink-0">
                <a href="{{ route('appointments.create') }}" class="btn btn-light text-primary fw-bold px-4 py-2 rounded-3">
                    <i class="bi bi-calendar2-check me-2"></i>Request Appointment
                </a>
                <a href="{{ route('contact.index') }}" class="btn btn-outline-light fw-semibold px-4 py-2 rounded-3">
                    <i class="bi bi-telephone me-2"></i>Contact Clinic
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
