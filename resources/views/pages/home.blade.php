@extends('layouts.app')

@section('title', ($clinicSettings['clinic_name'] ?? 'Medicare Family Clinic') . ' - Home')

@push('styles')
<style>
    .mc-home-hero {
        background: radial-gradient(circle at 85% 15%, rgba(14, 165, 164, 0.12), transparent 45%),
                    linear-gradient(135deg, #f2f8ff 0%, #ffffff 55%, #eaf3ff 100%);
        border-bottom: 1px solid var(--mc-border);
    }

    .mc-home-info-card {
        border: 1px solid rgba(11, 99, 206, 0.12);
        box-shadow: 0 18px 40px rgba(15, 41, 66, 0.09);
    }

    .mc-info-row-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 1.05rem;
    }

    .mc-pillar-card {
        background: #ffffff;
        border: 1px solid var(--mc-border);
        border-radius: 1rem;
        padding: 1.5rem;
        height: 100%;
        box-shadow: var(--mc-shadow-sm);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .mc-pillar-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--mc-shadow-md);
    }

    .mc-home-cta {
        background: linear-gradient(125deg, #0c2238 0%, #0b63ce 100%);
    }
</style>
@endpush

@section('content')
@php
    $clinicName = $clinicSettings['clinic_name'] ?? 'Medicare Family Clinic';
    $clinicPhone = $clinicSettings['clinic_phone'] ?? '+91 80 4123 8900';
    $emergencyPhone = $clinicSettings['emergency_phone'] ?? '+91 80 4123 9911';
    $clinicHours = $clinicSettings['clinic_hours'] ?? 'Mon - Sat: 08:00 AM - 09:00 PM';
    $clinicAddress = $clinicSettings['clinic_address'] ?? '120 Healthcare Avenue, Indiranagar, Bengaluru';
    $clinicPhoneHref = preg_replace('/[^0-9+]/', '', $clinicPhone);
    $emergencyPhoneHref = preg_replace('/[^0-9+]/', '', $emergencyPhone);
@endphp

<!-- Clinic Hero Section -->
<section class="mc-home-hero py-5">
    <div class="container py-lg-4">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-7">
                <div class="mc-hero-badge mb-3">
                    <i class="bi bi-shield-check"></i>
                    <span>Trusted Family &amp; Specialty Healthcare</span>
                </div>
                <h1 class="display-5 fw-bold mb-3">
                    {{ $clinicSettings['hero_headline'] ?? 'Your Health, Our Priority.' }}
                </h1>
                <p class="lead text-secondary mb-4">
                    {{ $clinicSettings['hero_subheadline'] ?? 'Compassionate family doctors, specialist consultations, accurate in-house diagnostics, and a trusted pharmacy — all under one roof for your complete care.' }}
                </p>
                <div class="d-flex flex-wrap gap-3 mb-4">
                    <a href="{{ route('appointments.create') }}" class="btn mc-btn-primary btn-lg px-4">
                        <i class="bi bi-calendar2-check me-2"></i>Book an Appointment
                    </a>
                    <a href="{{ route('doctors.index') }}" class="btn btn-outline-primary btn-lg px-4 rounded-3 fw-semibold bg-white">
                        <i class="bi bi-person-badge me-2"></i>Meet Our Doctors
                    </a>
                </div>
                <div class="d-flex flex-wrap gap-3 gap-md-4 small fw-semibold text-secondary">
                    <span class="d-inline-flex align-items-center gap-1">
                        <i class="bi bi-check-circle-fill text-success"></i> Experienced Specialists
                    </span>
                    <span class="d-inline-flex align-items-center gap-1">
                        <i class="bi bi-check-circle-fill text-success"></i> Same-Day Appointments
                    </span>
                    <span class="d-inline-flex align-items-center gap-1">
                        <i class="bi bi-check-circle-fill text-success"></i> In-House Lab &amp; Pharmacy
                    </span>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="mc-card mc-home-info-card p-4 bg-white">
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
                        <div class="d-flex align-items-center gap-2">
                            <span class="mc-brand-icon" style="width: 36px; height: 36px; font-size: 1rem;">
                                <i class="bi bi-hospital"></i>
                            </span>
                            <div>
                                <h5 class="mb-0 fs-6 fw-bold">Visit Our Clinic</h5>
                                <div class="small text-muted">Walk-ins &amp; Online Booking</div>
                            </div>
                        </div>
                        <span class="badge bg-success-subtle text-success-emphasis rounded-pill px-3 py-2">
                            Open Today
                        </span>
                    </div>

                    <div class="d-grid gap-3">
                        <div class="d-flex align-items-start gap-3">
                            <span class="mc-info-row-icon bg-primary-subtle text-primary">
                                <i class="bi bi-clock"></i>
                            </span>
                            <div>
                                <div class="small text-muted fw-semibold">Consultation Hours</div>
                                <div class="fw-semibold text-dark small">{{ $clinicHours }}</div>
                            </div>
                        </div>

                        <div class="d-flex align-items-start gap-3">
                            <span class="mc-info-row-icon bg-info-subtle text-info-emphasis">
                                <i class="bi bi-telephone"></i>
                            </span>
                            <div>
                                <div class="small text-muted fw-semibold">Appointment Desk</div>
                                <a href="tel:{{ $clinicPhoneHref }}" class="fw-bold text-dark text-decoration-none small">{{ $clinicPhone }}</a>
                            </div>
                        </div>

                        <div class="d-flex align-items-start gap-3 p-2 rounded-3 bg-danger-subtle bg-opacity-50">
                            <span class="mc-info-row-icon bg-danger text-white">
                                <i class="bi bi-heart-pulse-fill"></i>
                            </span>
                            <div>
                                <div class="small text-danger fw-semibold">Emergency Helpline</div>
                                <a href="tel:{{ $emergencyPhoneHref }}" class="fw-bold text-danger text-decoration-none small">{{ $emergencyPhone }}</a>
                            </div>
                        </div>

                        <div class="d-flex align-items-start gap-3">
                            <span class="mc-info-row-icon bg-secondary-subtle text-secondary-emphasis">
                                <i class="bi bi-geo-alt"></i>
                            </span>
                            <div>
                                <div class="small text-muted fw-semibold">Location</div>
                                <div class="text-dark small">{{ $clinicAddress }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-top d-flex justify-content-between align-items-center">
                        <span class="small text-muted">Have a medical query?</span>
                        <a href="{{ route('contact.index') }}" class="small fw-bold text-primary text-decoration-none">
                            Contact Clinic <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Why Choose Our Clinic -->
<section class="py-5 bg-white border-bottom">
    <div class="container">
        <div class="text-center mx-auto mb-4" style="max-width: 640px;">
            <span class="text-primary fw-bold text-uppercase small">Why Choose {{ $clinicName }}</span>
            <h2 class="mt-1 mb-2">Complete Care Designed Around Your Family</h2>
            <p class="text-muted small mb-0">From routine health checkups to specialist consultations and diagnostics, we focus on safe, attentive medical care.</p>
        </div>
        <div class="row g-4">
            <div class="col-sm-6 col-lg-3">
                <div class="mc-pillar-card">
                    <div class="mc-icon-box mb-3"><i class="bi bi-person-badge"></i></div>
                    <h6 class="fw-bold mb-2">Qualified Doctors</h6>
                    <p class="small text-muted mb-0">Dedicated family physicians and specialists committed to clear diagnosis and ethical treatment.</p>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="mc-pillar-card">
                    <div class="mc-icon-box mb-3"><i class="bi bi-eyedropper"></i></div>
                    <h6 class="fw-bold mb-2">In-House Lab Tests</h6>
                    <p class="small text-muted mb-0">Accurate pathology and diagnostic testing with timely, confidential reports for faster care.</p>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="mc-pillar-card">
                    <div class="mc-icon-box mb-3"><i class="bi bi-capsule-pill"></i></div>
                    <h6 class="fw-bold mb-2">Trusted Pharmacy</h6>
                    <p class="small text-muted mb-0">Genuine prescribed medicines and healthcare essentials available conveniently at our clinic.</p>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="mc-pillar-card">
                    <div class="mc-icon-box mb-3"><i class="bi bi-clipboard2-check"></i></div>
                    <h6 class="fw-bold mb-2">Patient-First Visits</h6>
                    <p class="small text-muted mb-0">Easy slot booking, shorter waiting times, caring nursing support, and organized medical records.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Medical Services & Treatments -->
<section class="mc-section-padding">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
            <div>
                <span class="text-primary fw-bold text-uppercase small">Clinical Care</span>
                <h2 class="mt-1 mb-0">Medical Services &amp; Treatments</h2>
            </div>
            <a href="{{ route('services.index') }}" class="btn btn-outline-primary btn-sm rounded-3 px-3">
                View All Services <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        @if($services->isNotEmpty())
            <div class="row g-4">
                @foreach($services as $service)
                    <div class="col-md-6 col-lg-4">
                        <x-service-card :service="$service" />
                    </div>
                @endforeach
            </div>
        @else
            <div class="mc-card p-4 text-center text-muted">
                <i class="bi bi-heart-pulse fs-2 text-primary d-block mb-2"></i>
                <p class="mb-2">General consultations, preventive health checkups, diagnostics, and family care are available.</p>
                <a href="{{ route('appointments.create') }}" class="btn mc-btn-primary btn-sm">Schedule a Consultation</a>
            </div>
        @endif
    </div>
</section>

<!-- Our Doctors -->
<section class="mc-section-padding bg-white border-top border-bottom">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
            <div>
                <span class="text-primary fw-bold text-uppercase small">Our Medical Team</span>
                <h2 class="mt-1 mb-0">Meet Our Experienced Doctors</h2>
            </div>
            <a href="{{ route('doctors.index') }}" class="btn btn-outline-primary btn-sm rounded-3 px-3">
                View All Doctors <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        @if($doctors->isNotEmpty())
            <div class="row g-4">
                @foreach($doctors as $doctor)
                    <div class="col-sm-6 col-lg-3">
                        <x-doctor-card :doctor="$doctor" />
                    </div>
                @endforeach
            </div>
        @else
            <div class="mc-card p-4 text-center text-muted">
                <i class="bi bi-person-badge fs-2 text-primary d-block mb-2"></i>
                <p class="mb-2">Our doctors are available during clinic hours for scheduled appointments and walk-in visits.</p>
                <a href="{{ route('contact.index') }}" class="btn btn-outline-primary btn-sm">Contact Clinic Desk</a>
            </div>
        @endif
    </div>
</section>

<!-- Patient Testimonials -->
@if($testimonials->isNotEmpty())
<section class="mc-section-padding">
    <div class="container">
        <div class="text-center mx-auto mb-4" style="max-width: 600px;">
            <span class="text-primary fw-bold text-uppercase small">Patient Stories</span>
            <h2 class="mt-1 mb-2">Trusted by Families in Our Community</h2>
        </div>
        <div class="row g-4">
            @foreach($testimonials as $testimonial)
                <div class="col-md-6 col-lg-3">
                    <div class="mc-card p-4 h-100 d-flex flex-column">
                        <div class="text-warning small mb-2">
                            @for($star = 1; $star <= 5; $star++)
                                <i class="bi {{ $star <= ($testimonial->rating ?? 5) ? 'bi-star-fill' : 'bi-star' }}"></i>
                            @endfor
                        </div>
                        <p class="small text-secondary flex-grow-1 mb-3">"{{ $testimonial->message }}"</p>
                        <div class="border-top pt-3">
                            <div class="fw-bold small text-dark">{{ $testimonial->patient_name }}</div>
                            @if($testimonial->patient_title)
                                <div class="text-muted" style="font-size: 0.78rem;">{{ $testimonial->patient_title }}</div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- Appointment & Contact Call-to-Action Banner -->
<section class="py-5 mc-home-cta text-white">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <h3 class="text-white mb-2">Need a Doctor's Consultation Today?</h3>
                <p class="mb-2 text-white text-opacity-75">
                    Book your preferred appointment slot online or call our clinic desk for prompt assistance.
                </p>
                <div class="small text-white text-opacity-75 d-flex flex-wrap gap-3">
                    <span><i class="bi bi-geo-alt me-1"></i>{{ $clinicAddress }}</span>
                    <span><i class="bi bi-clock me-1"></i>{{ $clinicHours }}</span>
                </div>
            </div>
            <div class="col-lg-4 d-flex flex-wrap gap-2 justify-content-lg-end">
                <a href="{{ route('appointments.create') }}" class="btn btn-light text-primary fw-bold px-4">
                    <i class="bi bi-calendar2-plus me-1"></i>Book Appointment
                </a>
                <a href="tel:{{ $clinicPhoneHref }}" class="btn btn-outline-light fw-semibold px-3">
                    <i class="bi bi-telephone-fill me-1"></i>Call Clinic
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
