@extends('layouts.app')

@section('title', ($clinicSettings['clinic_name'] ?? 'Medicare Family Clinic') . ' - Home')

@push('styles')
<style>
    /* Editorial Deep-Navy Clinical Hero */
    .mc-editorial-hero {
        position: relative;
        background:
            radial-gradient(circle at 82% 18%, rgba(14, 165, 164, 0.24), transparent 42%),
            radial-gradient(circle at 12% 88%, rgba(56, 189, 248, 0.16), transparent 40%),
            linear-gradient(135deg, #07192b 0%, #0c2742 52%, #103457 100%);
        color: #f8fafc;
        overflow: hidden;
        padding: 4.5rem 0 6.25rem;
    }

    .mc-editorial-hero h1 {
        color: #ffffff;
        letter-spacing: -0.025em;
        line-height: 1.12;
    }

    .mc-live-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.55rem;
        padding: 0.42rem 0.95rem;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.16);
        color: #bae6fd;
        font-size: 0.82rem;
        font-weight: 600;
        backdrop-filter: blur(8px);
    }

    .mc-live-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #2dd4bf;
        box-shadow: 0 0 0 4px rgba(45, 212, 191, 0.22);
    }

    .mc-hero-btn-light {
        background: #ffffff;
        color: #0c2238;
        border: none;
        font-weight: 700;
        border-radius: 0.75rem;
        padding: 0.8rem 1.6rem;
        box-shadow: 0 12px 28px rgba(0, 0, 0, 0.22);
        transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
    }

    .mc-hero-btn-light:hover {
        background: #e0f2fe;
        color: #081b2e;
        transform: translateY(-2px);
        box-shadow: 0 16px 32px rgba(0, 0, 0, 0.28);
    }

    .mc-hero-btn-glass {
        background: rgba(255, 255, 255, 0.08);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.24);
        font-weight: 600;
        border-radius: 0.75rem;
        padding: 0.8rem 1.5rem;
        backdrop-filter: blur(8px);
        transition: background 0.2s ease, transform 0.2s ease;
    }

    .mc-hero-btn-glass:hover {
        background: rgba(255, 255, 255, 0.16);
        color: #ffffff;
        transform: translateY(-2px);
    }

    /* Bento Showcase Cluster */
    .mc-bento-main {
        background: rgba(255, 255, 255, 0.97);
        color: #1e293b;
        border-radius: 1.25rem;
        padding: 1.5rem;
        box-shadow: 0 24px 50px rgba(4, 15, 28, 0.35);
    }

    .mc-bento-mini {
        border-radius: 1.1rem;
        padding: 1.15rem 1.2rem;
        height: 100%;
        border: 1px solid rgba(255, 255, 255, 0.14);
        backdrop-filter: blur(10px);
    }

    .mc-bento-teal {
        background: linear-gradient(145deg, rgba(14, 165, 164, 0.26), rgba(13, 148, 136, 0.14));
        color: #f0fdfa;
    }

    .mc-bento-coral {
        background: linear-gradient(145deg, rgba(239, 68, 68, 0.26), rgba(185, 28, 28, 0.16));
        color: #fef2f2;
    }

    /* Overlapping Floating Concierge Strip */
    .mc-floating-strip-wrap {
        margin-top: -2.85rem;
        position: relative;
        z-index: 10;
    }

    .mc-floating-strip {
        background: #ffffff;
        border: 1px solid var(--mc-border);
        border-radius: 1.15rem;
        box-shadow: 0 18px 42px rgba(15, 41, 66, 0.10);
    }

    /* Editorial Numbered Philosophy Cards */
    .mc-mosaic-card {
        background: #ffffff;
        border: 1px solid var(--mc-border);
        border-radius: 1.15rem;
        padding: 1.5rem;
        height: 100%;
        position: relative;
        transition: transform 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease;
    }

    .mc-mosaic-card:hover {
        transform: translateY(-4px);
        border-color: rgba(14, 165, 164, 0.45);
        box-shadow: 0 14px 32px rgba(15, 41, 66, 0.08);
    }

    .mc-step-num {
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        color: var(--mc-teal);
        background: rgba(14, 165, 164, 0.10);
        padding: 0.25rem 0.6rem;
        border-radius: 999px;
    }

    /* Patient Journey Stepper */
    .mc-journey-section {
        background: linear-gradient(180deg, #f4f8fc 0%, #ffffff 100%);
    }

    .mc-journey-card {
        background: #ffffff;
        border: 1px solid var(--mc-border);
        border-radius: 1.15rem;
        padding: 1.75rem 1.5rem;
        height: 100%;
        box-shadow: var(--mc-shadow-sm);
    }

    .mc-journey-badge {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: #0c2238;
        color: #38bdf8;
        font-weight: 800;
        font-size: 0.95rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    /* Quote Card */
    .mc-quote-card {
        background: #ffffff;
        border: 1px solid var(--mc-border);
        border-radius: 1.15rem;
        padding: 1.6rem;
        height: 100%;
        position: relative;
        box-shadow: var(--mc-shadow-sm);
    }

    .mc-quote-mark {
        font-size: 2.2rem;
        line-height: 1;
        color: rgba(11, 99, 206, 0.16);
    }

    /* Rounded Floating Concierge CTA */
    .mc-concierge-cta {
        background:
            radial-gradient(circle at 90% 20%, rgba(14, 165, 164, 0.28), transparent 42%),
            linear-gradient(130deg, #081b2e 0%, #0d3155 60%, #0b63ce 100%);
        border-radius: 1.5rem;
        box-shadow: 0 24px 48px rgba(12, 34, 56, 0.22);
    }

    @media (max-width: 991.98px) {
        .mc-editorial-hero {
            padding: 3rem 0 4.5rem;
        }
        .mc-floating-strip-wrap {
            margin-top: -2rem;
        }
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

<!-- Editorial Deep-Navy Clinic Hero -->
<section class="mc-editorial-hero">
    <div class="container">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-7">
                <div class="mc-live-pill mb-3">
                    <span class="mc-live-dot"></span>
                    <span>Accepting New Patients &amp; Same-Day Consultations</span>
                </div>

                <h1 class="display-4 fw-bold mb-3">
                    {{ $clinicSettings['hero_headline'] ?? 'Your Health, Our Priority.' }}
                </h1>

                <p class="fs-5 text-info fw-semibold mb-3">
                    Modern clinical excellence, delivered with genuine human warmth.
                </p>

                <p class="text-white text-opacity-75 mb-4 pe-lg-4" style="font-size: 1.02rem;">
                    {{ $clinicSettings['hero_subheadline'] ?? "Healthcare shouldn't feel rushed or fragmented. At {$clinicName}, unhurried consultations, dependable in-house diagnostics, and verified pharmacy care come together in one calm neighborhood clinic." }}
                </p>

                <div class="d-flex flex-wrap gap-3">
                    <a href="{{ route('appointments.create') }}" class="btn mc-hero-btn-light">
                        <i class="bi bi-calendar2-check me-2 text-primary"></i>Reserve a Consultation
                    </a>
                    <a href="{{ route('doctors.index') }}" class="btn mc-hero-btn-glass">
                        <i class="bi bi-person-badge me-2"></i>Explore Specialists
                    </a>
                </div>
            </div>

            <!-- Asymmetric Clinical Bento Cluster -->
            <div class="col-lg-5">
                <div class="d-grid gap-3">
                    <div class="mc-bento-main">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill px-3 py-2 fw-semibold">
                                <i class="bi bi-hospital me-1"></i> One Roof &bull; Complete Care
                            </span>
                            <span class="small fw-semibold text-success">
                                <i class="bi bi-shield-check me-1"></i>Verified Care
                            </span>
                        </div>
                        <h5 class="fw-bold text-dark mb-3">Everything Your Family Needs in One Visit</h5>
                        <div class="row g-2 text-center">
                            <div class="col-4">
                                <div class="p-2 rounded-3 bg-light h-100">
                                    <i class="bi bi-clipboard2-heart text-primary fs-4 d-block mb-1"></i>
                                    <div class="fw-bold small text-dark lh-sm">Specialist Doctors</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-2 rounded-3 bg-light h-100">
                                    <i class="bi bi-eyedropper text-info fs-4 d-block mb-1"></i>
                                    <div class="fw-bold small text-dark lh-sm">On-Site Diagnostics</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-2 rounded-3 bg-light h-100">
                                    <i class="bi bi-capsule-pill text-success fs-4 d-block mb-1"></i>
                                    <div class="fw-bold small text-dark lh-sm">In-House Pharmacy</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="mc-bento-mini mc-bento-teal">
                                <div class="small text-uppercase fw-bold opacity-75 mb-1" style="font-size: 0.7rem;">
                                    <i class="bi bi-clock me-1"></i>Clinic Hours
                                </div>
                                <div class="fw-bold small mb-1">{{ $clinicHours }}</div>
                                <div class="opacity-75" style="font-size: 0.76rem;">Walk-in consultations welcome</div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="mc-bento-mini mc-bento-coral">
                                <div class="small text-uppercase fw-bold opacity-75 mb-1" style="font-size: 0.7rem;">
                                    <i class="bi bi-heart-pulse-fill me-1"></i>Emergency Line
                                </div>
                                <a href="tel:{{ $emergencyPhoneHref }}" class="fw-bold small text-white text-decoration-none d-block mb-1">
                                    {{ $emergencyPhone }}
                                </a>
                                <div class="opacity-75" style="font-size: 0.76rem;">Direct urgent care support</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Overlapping Floating Quick-Access Clinic Bar -->
<div class="container mc-floating-strip-wrap">
    <div class="mc-floating-strip p-3 p-md-4">
        <div class="row g-3 align-items-center">
            <div class="col-md-4 border-md-end">
                <div class="d-flex align-items-center gap-3">
                    <div class="mc-icon-box" style="width: 46px; height: 46px; font-size: 1.2rem;">
                        <i class="bi bi-telephone-fill"></i>
                    </div>
                    <div>
                        <div class="small text-muted fw-semibold">Appointment Desk</div>
                        <a href="tel:{{ $clinicPhoneHref }}" class="fw-bold text-dark text-decoration-none">{{ $clinicPhone }}</a>
                    </div>
                </div>
            </div>
            <div class="col-md-5">
                <div class="d-flex align-items-center gap-3">
                    <div class="mc-icon-box" style="width: 46px; height: 46px; font-size: 1.2rem;">
                        <i class="bi bi-geo-alt-fill"></i>
                    </div>
                    <div>
                        <div class="small text-muted fw-semibold">Visit Us At</div>
                        <div class="fw-semibold text-dark small">{{ $clinicAddress }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 text-md-end">
                <a href="{{ route('contact.index') }}" class="btn btn-outline-primary rounded-3 fw-semibold w-100 w-md-auto">
                    Directions &amp; Contact <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Our Care Philosophy (Editorial Split + 2x2 Mosaic) -->
<section class="mc-section-padding">
    <div class="container">
        <div class="row g-4 g-lg-5 align-items-center">
            <div class="col-lg-5">
                <span class="text-uppercase fw-bold small" style="color: var(--mc-teal); letter-spacing: 0.08em;">
                    Our Care Philosophy
                </span>
                <h2 class="mt-2 mb-3">Thoughtful Medicine That Listens First and Treats Precisely</h2>
                <p class="text-secondary mb-4">
                    We built {{ $clinicName }} around a simple promise: every patient deserves clear answers, unhurried clinical attention, and dependable follow-through — whether visiting for a routine checkup or ongoing family care.
                </p>
                <div class="d-flex flex-wrap gap-2 mb-4">
                    <span class="badge bg-white border text-dark px-3 py-2 rounded-pill fw-semibold">
                        <i class="bi bi-check-circle-fill text-success me-1"></i> Ethical Diagnosis
                    </span>
                    <span class="badge bg-white border text-dark px-3 py-2 rounded-pill fw-semibold">
                        <i class="bi bi-check-circle-fill text-success me-1"></i> Certified Lab Reports
                    </span>
                    <span class="badge bg-white border text-dark px-3 py-2 rounded-pill fw-semibold">
                        <i class="bi bi-check-circle-fill text-success me-1"></i> 100% Genuine Medicines
                    </span>
                </div>
                <a href="{{ route('about') }}" class="btn btn-outline-dark rounded-3 fw-semibold px-4">
                    About Our Clinic <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="col-lg-7">
                <div class="row g-3 g-md-4">
                    <div class="col-sm-6">
                        <div class="mc-mosaic-card">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="mc-step-num">01</span>
                                <i class="bi bi-clipboard2-heart text-primary fs-4"></i>
                            </div>
                            <h6 class="fw-bold mb-2">Unhurried Consultations</h6>
                            <p class="small text-muted mb-0">Attentive physicians who listen closely to your concerns, review health history, and explain every step clearly.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="mc-mosaic-card">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="mc-step-num">02</span>
                                <i class="bi bi-eyedropper text-info fs-4"></i>
                            </div>
                            <h6 class="fw-bold mb-2">Precision In-House Lab</h6>
                            <p class="small text-muted mb-0">Convenient on-site diagnostic testing with accurate, confidential reports delivered promptly to guide treatment.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="mc-mosaic-card">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="mc-step-num">03</span>
                                <i class="bi bi-capsule-pill text-success fs-4"></i>
                            </div>
                            <h6 class="fw-bold mb-2">Curated Clinical Pharmacy</h6>
                            <p class="small text-muted mb-0">Quality-checked medicines dispensed accurately right after your visit, with clear dosage guidance.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="mc-mosaic-card">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="mc-step-num">04</span>
                                <i class="bi bi-file-earmark-medical text-warning fs-4"></i>
                            </div>
                            <h6 class="fw-bold mb-2">Continuity of Care</h6>
                            <p class="small text-muted mb-0">Well-organized visit records and easy follow-up scheduling to support long-term wellness for every family member.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Specialized Treatments -->
<section class="mc-section-padding bg-white border-top border-bottom">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
            <div>
                <span class="text-uppercase fw-bold small" style="color: var(--mc-teal); letter-spacing: 0.08em;">
                    Specialized Treatments
                </span>
                <h2 class="mt-1 mb-0">Care Tailored to Every Stage of Life</h2>
            </div>
            <a href="{{ route('services.index') }}" class="btn btn-outline-primary btn-sm rounded-3 px-3 fw-semibold">
                All Treatments <i class="bi bi-arrow-right ms-1"></i>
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
                <p class="mb-2">Comprehensive family consultations, preventive health screenings, and diagnostic services are available daily.</p>
                <a href="{{ route('appointments.create') }}" class="btn mc-btn-primary btn-sm">Schedule a Visit</a>
            </div>
        @endif
    </div>
</section>

<!-- Calm 3-Step Patient Experience -->
<section class="mc-section-padding mc-journey-section">
    <div class="container">
        <div class="text-center mx-auto mb-5" style="max-width: 620px;">
            <span class="text-uppercase fw-bold small" style="color: var(--mc-teal); letter-spacing: 0.08em;">
                Your Visit Experience
            </span>
            <h2 class="mt-1 mb-2">Simple, Calm &amp; Coordinated Care</h2>
            <p class="text-muted small mb-0">Designed to remove waiting-room stress and make every clinic visit smooth from arrival to recovery.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="mc-journey-card">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="mc-journey-badge">01</span>
                        <i class="bi bi-calendar2-plus text-primary fs-4"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Choose Your Slot</h5>
                    <p class="small text-muted mb-0">Pick your preferred doctor and consultation time online in moments, or walk in comfortably during clinic hours.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="mc-journey-card">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="mc-journey-badge">02</span>
                        <i class="bi bi-person-badge text-primary fs-4"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Personal Consultation</h5>
                    <p class="small text-muted mb-0">Receive attentive preliminary health checks and an unhurried, thorough consultation with your specialist.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="mc-journey-card">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="mc-journey-badge">03</span>
                        <i class="bi bi-clipboard2-check text-primary fs-4"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Diagnostics &amp; Recovery</h5>
                    <p class="small text-muted mb-0">Complete lab tests and collect verified prescriptions on-site, with clear treatment guidance and follow-up support.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Meet Our Specialists -->
<section class="mc-section-padding bg-white border-top border-bottom">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
            <div>
                <span class="text-uppercase fw-bold small" style="color: var(--mc-teal); letter-spacing: 0.08em;">
                    Clinical Leadership
                </span>
                <h2 class="mt-1 mb-0">Doctors Dedicated to Your Wellbeing</h2>
            </div>
            <a href="{{ route('doctors.index') }}" class="btn btn-outline-primary btn-sm rounded-3 px-3 fw-semibold">
                All Specialists <i class="bi bi-arrow-right ms-1"></i>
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
                <p class="mb-2">Our doctors are available throughout clinic hours for both scheduled appointments and walk-in care.</p>
                <a href="{{ route('contact.index') }}" class="btn btn-outline-primary btn-sm">Reach Our Desk</a>
            </div>
        @endif
    </div>
</section>

<!-- Patient Stories -->
@if($testimonials->isNotEmpty())
<section class="mc-section-padding">
    <div class="container">
        <div class="text-center mx-auto mb-5" style="max-width: 600px;">
            <span class="text-uppercase fw-bold small" style="color: var(--mc-teal); letter-spacing: 0.08em;">
                Patient Voices
            </span>
            <h2 class="mt-1 mb-0">Stories From Families We Care For</h2>
        </div>
        <div class="row g-4">
            @foreach($testimonials as $testimonial)
                <div class="col-md-6 col-lg-3">
                    <div class="mc-quote-card d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="text-warning small">
                                @for($star = 1; $star <= 5; $star++)
                                    <i class="bi {{ $star <= ($testimonial->rating ?? 5) ? 'bi-star-fill' : 'bi-star' }}"></i>
                                @endfor
                            </div>
                            <i class="bi bi-chat-quote mc-quote-mark"></i>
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

<!-- Floating Rounded Appointment Concierge Banner -->
<section class="py-5">
    <div class="container">
        <div class="mc-concierge-cta p-4 p-md-5 text-white">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="badge bg-white bg-opacity-10 text-info border border-info border-opacity-25 rounded-pill px-3 py-2 mb-3">
                        <i class="bi bi-heart-pulse-fill me-1"></i> Caring for You Every Day
                    </span>
                    <h2 class="text-white mb-2">Ready to Prioritize Your Health?</h2>
                    <p class="text-white text-opacity-75 mb-3">
                        Schedule your consultation online in seconds or speak directly with our reception team for guidance.
                    </p>
                    <div class="small text-white text-opacity-75 d-flex flex-wrap gap-3">
                        <span><i class="bi bi-geo-alt me-1 text-info"></i>{{ $clinicAddress }}</span>
                        <span><i class="bi bi-clock me-1 text-info"></i>{{ $clinicHours }}</span>
                    </div>
                </div>
                <div class="col-lg-4 d-flex flex-wrap gap-2 justify-content-lg-end">
                    <a href="{{ route('appointments.create') }}" class="btn mc-hero-btn-light">
                        <i class="bi bi-calendar2-check me-2 text-primary"></i>Book Your Visit
                    </a>
                    <a href="tel:{{ $clinicPhoneHref }}" class="btn mc-hero-btn-glass">
                        <i class="bi bi-telephone-fill me-2"></i>Call Desk
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
