@extends('layouts.app')

@section('title', ($clinicSettings['clinic_name'] ?? 'Medicare Family Clinic') . ' - Home')

@push('styles')
<style>
    /* Luminous Soft-Blue & Mint Healthcare Hero */
    .mc-light-hero {
        position: relative;
        background:
            radial-gradient(circle at 86% 14%, rgba(var(--mc-secondary-rgb, 14, 165, 164), 0.16), transparent 44%),
            radial-gradient(circle at 10% 82%, rgba(var(--mc-primary-rgb, 11, 99, 206), 0.12), transparent 45%),
            linear-gradient(135deg, #f3f9ff 0%, #ffffff 48%, #edfdf8 100%);
        color: var(--mc-text, #1e3348);
        overflow: hidden;
        padding: 3.75rem 0 5.5rem;
        border-bottom: 1px solid var(--mc-border);
    }

    [data-theme="dark"] .mc-light-hero {
        background:
            radial-gradient(circle at 86% 14%, rgba(var(--mc-secondary-rgb, 14, 165, 164), 0.22), transparent 46%),
            radial-gradient(circle at 10% 82%, rgba(var(--mc-primary-rgb, 11, 99, 206), 0.22), transparent 46%),
            linear-gradient(135deg, #0b1625 0%, #0f1f33 52%, #0c2428 100%);
    }

    .mc-hero-orb {
        position: absolute;
        border-radius: 50%;
        pointer-events: none;
        filter: blur(40px);
        opacity: 0.45;
        animation: mc-gentle-float 9s ease-in-out infinite;
    }

    .mc-hero-orb-1 {
        width: 280px;
        height: 280px;
        top: -80px;
        right: 8%;
        background: rgba(var(--mc-secondary-rgb, 14, 165, 164), 0.22);
    }

    .mc-hero-orb-2 {
        width: 220px;
        height: 220px;
        bottom: -70px;
        left: 4%;
        background: rgba(var(--mc-primary-rgb, 11, 99, 206), 0.18);
        animation-delay: -4s;
    }

    @keyframes mc-gentle-float {
        0%, 100% { transform: translateY(0) scale(1); }
        50% { transform: translateY(-10px) scale(1.03); }
    }

    .mc-light-hero h1 {
        color: var(--mc-navy);
        letter-spacing: -0.03em;
        line-height: 1.1;
    }

    .mc-hero-accent-text {
        background: linear-gradient(120deg, var(--mc-primary), var(--mc-secondary, var(--mc-teal)));
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
    }

    .mc-live-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.55rem;
        padding: 0.44rem 1rem;
        border-radius: 999px;
        background: var(--mc-surface);
        border: 1px solid rgba(var(--mc-secondary-rgb, 14, 165, 164), 0.30);
        color: var(--mc-navy);
        font-size: 0.82rem;
        font-weight: 700;
        box-shadow: 0 6px 18px rgba(15, 41, 66, 0.06);
    }

    .mc-live-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background: #10b981;
        box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.22);
        animation: mc-pulse-dot 2.2s ease-in-out infinite;
    }

    @keyframes mc-pulse-dot {
        0%, 100% { box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.22); }
        50% { box-shadow: 0 0 0 8px rgba(16, 185, 129, 0.08); }
    }

    .mc-hero-btn-secondary {
        background: var(--mc-surface);
        color: var(--mc-navy);
        border: 1.5px solid var(--mc-border);
        font-weight: 700;
        border-radius: 0.8rem;
        padding: 0.78rem 1.45rem;
        box-shadow: var(--mc-shadow-sm);
        transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease, color 0.2s ease;
    }

    .mc-hero-btn-secondary:hover {
        border-color: var(--mc-primary);
        color: var(--mc-primary);
        transform: translateY(-2px);
        box-shadow: var(--mc-shadow-md);
    }

    /* Light Glass Bento Showcase */
    .mc-bento-main {
        background: var(--mc-surface);
        border: 1px solid var(--mc-border);
        border-radius: 1.4rem;
        padding: 1.5rem;
        box-shadow: 0 20px 44px rgba(15, 41, 66, 0.08);
        position: relative;
        z-index: 1;
    }

    .mc-bento-pillar {
        background: linear-gradient(180deg, var(--mc-primary-soft) 0%, var(--mc-surface) 100%);
        border: 1px solid var(--mc-border);
        border-radius: 1rem;
        padding: 0.9rem 0.6rem;
        height: 100%;
        transition: transform 0.2s ease, border-color 0.2s ease;
    }

    .mc-bento-pillar:hover {
        transform: translateY(-3px);
        border-color: rgba(var(--mc-primary-rgb, 11, 99, 206), 0.35);
    }

    .mc-bento-mini {
        border-radius: 1.15rem;
        padding: 1.1rem 1.2rem;
        height: 100%;
        border: 1px solid var(--mc-border);
        box-shadow: var(--mc-shadow-sm);
    }

    .mc-bento-mint {
        background: linear-gradient(145deg, #ecfdf5 0%, #f0fdfa 100%);
        border-color: #bbf7d0;
        color: #064e3b;
    }

    [data-theme="dark"] .mc-bento-mint {
        background: linear-gradient(145deg, rgba(16, 185, 129, 0.18), rgba(14, 165, 164, 0.12));
        border-color: rgba(16, 185, 129, 0.35);
        color: #d1fae5;
    }

    .mc-bento-coral {
        background: linear-gradient(145deg, #fff5f5 0%, #fef2f2 100%);
        border-color: #fecaca;
        color: #7f1d1d;
    }

    [data-theme="dark"] .mc-bento-coral {
        background: linear-gradient(145deg, rgba(239, 68, 68, 0.20), rgba(185, 28, 28, 0.14));
        border-color: rgba(248, 113, 113, 0.35);
        color: #fee2e2;
    }

    /* Overlapping Floating Concierge Strip */
    .mc-floating-strip-wrap {
        margin-top: -2.65rem;
        position: relative;
        z-index: 10;
    }

    .mc-floating-strip {
        background: var(--mc-surface);
        border: 1px solid var(--mc-border);
        border-radius: 1.25rem;
        box-shadow: 0 18px 42px rgba(15, 41, 66, 0.08);
    }

    /* Soft Tinted Healthcare Section Backgrounds */
    .mc-section-mint {
        background: linear-gradient(180deg, #f1fcf9 0%, #f7fbff 100%);
        border-top: 1px solid var(--mc-border);
        border-bottom: 1px solid var(--mc-border);
    }

    [data-theme="dark"] .mc-section-mint {
        background: linear-gradient(180deg, #0d1f29 0%, #0f1b2c 100%);
    }

    .mc-section-sky {
        background: linear-gradient(180deg, #f4f9ff 0%, #ffffff 100%);
    }

    [data-theme="dark"] .mc-section-sky {
        background: linear-gradient(180deg, #0e1a2b 0%, #0b1522 100%);
    }

    .mc-section-surface {
        background: var(--mc-surface);
        border-top: 1px solid var(--mc-border);
        border-bottom: 1px solid var(--mc-border);
    }

    .mc-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        font-size: 0.76rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.09em;
        color: var(--mc-secondary, var(--mc-teal));
        background: rgba(var(--mc-secondary-rgb, 14, 165, 164), 0.10);
        padding: 0.32rem 0.78rem;
        border-radius: 999px;
    }

    /* Numbered Philosophy & Facility Cards */
    .mc-mosaic-card {
        background: var(--mc-surface);
        border: 1px solid var(--mc-border);
        border-radius: 1.2rem;
        padding: 1.5rem;
        height: 100%;
        position: relative;
        box-shadow: var(--mc-shadow-sm);
        transition: transform 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease;
    }

    .mc-mosaic-card:hover {
        transform: translateY(-4px);
        border-color: rgba(var(--mc-secondary-rgb, 14, 165, 164), 0.48);
        box-shadow: var(--mc-shadow-md);
    }

    .mc-step-num {
        font-size: 0.74rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        color: var(--mc-secondary, var(--mc-teal));
        background: rgba(var(--mc-secondary-rgb, 14, 165, 164), 0.12);
        padding: 0.28rem 0.65rem;
        border-radius: 999px;
    }

    /* Quick Appointment Booking Bar */
    .mc-quick-book-card {
        background: linear-gradient(135deg, rgba(var(--mc-primary-rgb, 11, 99, 206), 0.07) 0%, rgba(var(--mc-secondary-rgb, 14, 165, 164), 0.09) 100%);
        border: 1px solid rgba(var(--mc-primary-rgb, 11, 99, 206), 0.18);
        border-radius: 1.35rem;
    }

    .mc-journey-card {
        background: var(--mc-surface);
        border: 1px solid var(--mc-border);
        border-radius: 1.2rem;
        padding: 1.65rem 1.45rem;
        height: 100%;
        box-shadow: var(--mc-shadow-sm);
        transition: transform 0.22s ease, box-shadow 0.22s ease;
    }

    .mc-journey-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--mc-shadow-md);
    }

    .mc-journey-badge {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: linear-gradient(135deg, var(--mc-primary), var(--mc-secondary, var(--mc-teal)));
        color: var(--mc-on-primary, #ffffff);
        font-weight: 800;
        font-size: 0.95rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 8px 18px rgba(var(--mc-primary-rgb, 11, 99, 206), 0.22);
    }

    /* Facility & Benefit Cards */
    .mc-facility-card {
        background: var(--mc-surface);
        border: 1px solid var(--mc-border);
        border-radius: 1.2rem;
        padding: 1.5rem;
        height: 100%;
        box-shadow: var(--mc-shadow-sm);
        transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
    }

    .mc-facility-card:hover {
        transform: translateY(-4px);
        border-color: rgba(var(--mc-primary-rgb, 11, 99, 206), 0.35);
        box-shadow: var(--mc-shadow-md);
    }

    .mc-nurse-card {
        background: linear-gradient(160deg, var(--mc-surface) 0%, rgba(var(--mc-secondary-rgb, 14, 165, 164), 0.06) 100%);
        border: 1px solid var(--mc-border);
        border-radius: 1.15rem;
        padding: 1.35rem;
        height: 100%;
        box-shadow: var(--mc-shadow-sm);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .mc-nurse-card:hover {
        transform: translateY(-3px);
        box-shadow: var(--mc-shadow-md);
    }

    /* Quote Card */
    .mc-quote-card {
        background: var(--mc-surface);
        border: 1px solid var(--mc-border);
        border-radius: 1.2rem;
        padding: 1.6rem;
        height: 100%;
        position: relative;
        box-shadow: var(--mc-shadow-sm);
        transition: transform 0.22s ease, box-shadow 0.22s ease;
    }

    .mc-quote-card:hover {
        transform: translateY(-3px);
        box-shadow: var(--mc-shadow-md);
    }

    .mc-quote-mark {
        font-size: 2rem;
        line-height: 1;
        color: rgba(var(--mc-primary-rgb, 11, 99, 206), 0.22);
    }

    /* Light Sky-Mint Concierge Contact & CTA Banner */
    .mc-concierge-cta {
        background:
            radial-gradient(circle at 92% 18%, rgba(var(--mc-secondary-rgb, 14, 165, 164), 0.22), transparent 46%),
            radial-gradient(circle at 8% 85%, rgba(var(--mc-primary-rgb, 11, 99, 206), 0.16), transparent 45%),
            linear-gradient(130deg, #edf6ff 0%, #f5fffe 55%, #e8fbf5 100%);
        border: 1px solid rgba(var(--mc-primary-rgb, 11, 99, 206), 0.18);
        border-radius: 1.6rem;
        box-shadow: 0 20px 44px rgba(15, 41, 66, 0.08);
    }

    [data-theme="dark"] .mc-concierge-cta {
        background:
            radial-gradient(circle at 92% 18%, rgba(var(--mc-secondary-rgb, 14, 165, 164), 0.24), transparent 46%),
            linear-gradient(130deg, #10243a 0%, #112d3c 55%, #0e2c2f 100%);
        border-color: rgba(var(--mc-secondary-rgb, 14, 165, 164), 0.30);
    }

    .mc-contact-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.5rem 0.9rem;
        border-radius: 0.8rem;
        background: var(--mc-surface);
        border: 1px solid var(--mc-border);
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--mc-navy);
    }

    /* Subtle Scroll Reveal */
    .mc-reveal {
        animation: mc-fade-up 0.55s ease both;
    }

    @keyframes mc-fade-up {
        from { opacity: 0; transform: translateY(14px); }
        to { opacity: 1; transform: translateY(0); }
    }

    @media (max-width: 991.98px) {
        .mc-light-hero {
            padding: 2.5rem 0 4.25rem;
        }
        .mc-floating-strip-wrap {
            margin-top: -1.85rem;
        }
    }

    @media (max-width: 575.98px) {
        .mc-light-hero {
            padding: 2rem 0 3.75rem;
        }
        .mc-bento-main {
            padding: 1.15rem;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .mc-hero-orb,
        .mc-live-dot,
        .mc-reveal {
            animation: none !important;
        }
    }
</style>
@endpush

@section('content')
@php
    $clinicName = $clinicSettings['clinic_name'] ?? 'Medicare Family Clinic';
    $clinicPhone = $clinicSettings['clinic_phone'] ?: '+91 80 4123 8900';
    $emergencyPhone = $clinicSettings['emergency_phone'] ?: '+91 80 4123 9911';
    $clinicEmail = $clinicSettings['clinic_email'] ?: 'care@medicareclinic.com';
    $clinicHours = $clinicSettings['clinic_hours'] ?: 'Mon - Sat: 08:00 AM - 09:00 PM';
    $clinicAddress = $clinicSettings['clinic_address'] ?: '120 Healthcare Avenue, Indiranagar, Bengaluru';
    $clinicPhoneHref = preg_replace('/[^0-9+]/', '', $clinicPhone);
    $emergencyPhoneHref = preg_replace('/[^0-9+]/', '', $emergencyPhone);
@endphp

<!-- 1. Luminous Light Healthcare Hero -->
<section class="mc-light-hero">
    <span class="mc-hero-orb mc-hero-orb-1" aria-hidden="true"></span>
    <span class="mc-hero-orb mc-hero-orb-2" aria-hidden="true"></span>

    <div class="container position-relative">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-7 mc-reveal">
                <div class="mc-live-pill mb-3">
                    <span class="mc-live-dot"></span>
                    <span>Accepting New Patients &amp; Same-Day Consultations</span>
                </div>

                <h1 class="display-4 fw-extrabold mb-3">
                    {{ $clinicSettings['hero_headline'] ?? 'Your Health, Our Priority.' }}
                </h1>

                <p class="fs-5 fw-bold mc-hero-accent-text mb-3">
                    Modern clinical excellence, delivered with genuine human warmth.
                </p>

                <p class="text-secondary mb-4 pe-lg-4" style="font-size: 1.03rem;">
                    {{ $clinicSettings['hero_subheadline'] ?: "Healthcare shouldn't feel rushed or fragmented. At {$clinicName}, unhurried consultations, dependable in-house diagnostics, and verified pharmacy care come together in one calm neighborhood clinic." }}
                </p>

                <div class="d-flex flex-wrap gap-2 gap-sm-3 mb-4">
                    <a href="{{ route('appointments.create') }}" class="btn mc-btn-primary btn-lg px-4 py-2">
                        <i class="bi bi-calendar2-check me-2"></i>Reserve a Consultation
                    </a>
                    <a href="{{ route('doctors.index') }}" class="btn mc-hero-btn-secondary">
                        <i class="bi bi-person-badge me-2 text-primary"></i>Explore Specialists
                    </a>
                </div>

                <div class="d-flex flex-wrap gap-3 small fw-semibold text-secondary">
                    <span class="d-inline-flex align-items-center gap-1">
                        <i class="bi bi-patch-check-fill text-success"></i> Board-Certified Specialists
                    </span>
                    <span class="d-inline-flex align-items-center gap-1">
                        <i class="bi bi-shield-check text-primary"></i> Digital Prescriptions &amp; EMR
                    </span>
                    <span class="d-inline-flex align-items-center gap-1">
                        <i class="bi bi-clock-history text-info"></i> Walk-In &amp; Online Slots
                    </span>
                </div>
            </div>

            <!-- Asymmetric Light Clinical Bento Cluster -->
            <div class="col-lg-5 mc-reveal">
                <div class="d-grid gap-3">
                    <div class="mc-bento-main">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill px-3 py-2 fw-semibold">
                                <i class="bi bi-hospital me-1"></i> One Roof &bull; Complete Care
                            </span>
                            <span class="small fw-bold text-success">
                                <i class="bi bi-shield-check me-1"></i>Verified Care
                            </span>
                        </div>
                        <h5 class="fw-bold mb-3">Everything Your Family Needs in One Visit</h5>
                        <div class="row g-2 text-center">
                            <div class="col-4">
                                <div class="mc-bento-pillar">
                                    <i class="bi bi-clipboard2-heart text-primary fs-4 d-block mb-1"></i>
                                    <div class="fw-bold small lh-sm">Specialist Doctors</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="mc-bento-pillar">
                                    <i class="bi bi-eyedropper text-info fs-4 d-block mb-1"></i>
                                    <div class="fw-bold small lh-sm">On-Site Diagnostics</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="mc-bento-pillar">
                                    <i class="bi bi-capsule-pill text-success fs-4 d-block mb-1"></i>
                                    <div class="fw-bold small lh-sm">In-House Pharmacy</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="mc-bento-mini mc-bento-mint">
                                <div class="small text-uppercase fw-bold opacity-75 mb-1" style="font-size: 0.7rem;">
                                    <i class="bi bi-clock-fill me-1"></i>Clinic Hours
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
                                <a href="tel:{{ $emergencyPhoneHref }}" class="fw-bold small text-reset text-decoration-none d-block mb-1">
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

<!-- 2. Overlapping Floating Quick-Access Clinic Bar -->
<div class="container mc-floating-strip-wrap">
    <div class="mc-floating-strip p-3 p-md-4">
        <div class="row g-3 align-items-center">
            <div class="col-md-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="mc-icon-box flex-shrink-0" style="width: 46px; height: 46px; font-size: 1.15rem;">
                        <i class="bi bi-telephone-fill"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="small text-muted fw-semibold">Appointment Desk</div>
                        <a href="tel:{{ $clinicPhoneHref }}" class="fw-bold text-decoration-none d-block text-truncate mc-text-heading">{{ $clinicPhone }}</a>
                    </div>
                </div>
            </div>
            <div class="col-md-5">
                <div class="d-flex align-items-center gap-3">
                    <div class="mc-icon-box flex-shrink-0" style="width: 46px; height: 46px; font-size: 1.15rem;">
                        <i class="bi bi-geo-alt-fill"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="small text-muted fw-semibold">Visit Us At</div>
                        <div class="fw-semibold small mc-text-heading">{{ $clinicAddress }}</div>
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

<!-- 3. About the Clinic (Our Care Philosophy) -->
<section class="mc-section-padding">
    <div class="container">
        <div class="row g-4 g-lg-5 align-items-center">
            <div class="col-lg-5">
                <span class="mc-eyebrow mb-2">
                    <i class="bi bi-heart-pulse"></i> About Our Clinic
                </span>
                <h2 class="mt-2 mb-3">Thoughtful Medicine That Listens First and Treats Precisely</h2>
                <p class="text-secondary mb-4">
                    We built {{ $clinicName }} around a simple promise: every patient deserves clear answers, unhurried clinical attention, and dependable follow-through — whether visiting for a routine checkup or ongoing family care.
                </p>
                <div class="d-flex flex-wrap gap-2 mb-4">
                    <span class="badge mc-soft-badge px-3 py-2 rounded-pill fw-semibold">
                        <i class="bi bi-check-circle-fill text-success me-1"></i> Ethical Diagnosis
                    </span>
                    <span class="badge mc-soft-badge px-3 py-2 rounded-pill fw-semibold">
                        <i class="bi bi-check-circle-fill text-success me-1"></i> Certified Lab Reports
                    </span>
                    <span class="badge mc-soft-badge px-3 py-2 rounded-pill fw-semibold">
                        <i class="bi bi-check-circle-fill text-success me-1"></i> 100% Genuine Medicines
                    </span>
                </div>
                <a href="{{ route('about') }}" class="btn btn-outline-primary rounded-3 fw-semibold px-4">
                    Learn More About Us <i class="bi bi-arrow-right ms-1"></i>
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
                            <p class="small text-muted mb-0">Well-organized digital visit records and easy follow-up scheduling to support long-term wellness for every family member.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 4. Specialized Treatments & Services -->
<section class="mc-section-padding mc-section-surface">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
            <div>
                <span class="mc-eyebrow mb-2">
                    <i class="bi bi-bandaid"></i> Treatments &amp; Services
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

<!-- 5. Clinic Facilities -->
<section class="mc-section-padding mc-section-mint">
    <div class="container">
        <div class="text-center mx-auto mb-5" style="max-width: 660px;">
            <span class="mc-eyebrow mb-2">
                <i class="bi bi-building"></i> Clinic Facilities
            </span>
            <h2 class="mt-1 mb-2">Modern Infrastructure Under One Calm Roof</h2>
            <p class="text-muted small mb-0">Every clinical station — from walk-in vitals triage to diagnostics and pharmacy dispensing — works together seamlessly.</p>
        </div>

        <div class="row g-4">
            <div class="col-sm-6 col-lg-3">
                <div class="mc-facility-card">
                    <div class="mc-icon-box mb-3">
                        <i class="bi bi-clipboard2-pulse"></i>
                    </div>
                    <h6 class="fw-bold mb-2">Nurse Vitals &amp; Triage Desk</h6>
                    <p class="small text-muted mb-0">Fast walk-in token registration with accurate weight, BP, temperature, pulse, and SpO2 checks before consultation.</p>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="mc-facility-card">
                    <div class="mc-icon-box mb-3" style="background: rgba(14, 165, 164, 0.12); color: var(--mc-secondary, #0ea5a4);">
                        <i class="bi bi-eyedropper"></i>
                    </div>
                    <h6 class="fw-bold mb-2">In-House Diagnostic Lab</h6>
                    <p class="small text-muted mb-0">On-site specimen collection, lab catalog tests, and verified digital diagnostic reports linked directly to your chart.</p>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="mc-facility-card">
                    <div class="mc-icon-box mb-3" style="background: rgba(16, 185, 129, 0.12); color: #059669;">
                        <i class="bi bi-capsule-pill"></i>
                    </div>
                    <h6 class="fw-bold mb-2">Verified Clinic Pharmacy</h6>
                    <p class="small text-muted mb-0">Batch-tracked genuine medicines, prescription verification, and an online healthcare products store for home needs.</p>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="mc-facility-card">
                    <div class="mc-icon-box mb-3" style="background: rgba(245, 158, 11, 0.14); color: #d97706;">
                        <i class="bi bi-door-open"></i>
                    </div>
                    <h6 class="fw-bold mb-2">Consultation &amp; Procedure Rooms</h6>
                    <p class="small text-muted mb-0">Clean, well-equipped specialist rooms and dedicated injection, dressing, and nebulization care areas.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 6. Doctors & Nurses -->
<section class="mc-section-padding mc-section-surface">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
            <div>
                <span class="mc-eyebrow mb-2">
                    <i class="bi bi-people"></i> Doctors &amp; Nursing Care Team
                </span>
                <h2 class="mt-1 mb-0">Doctors Dedicated to Your Wellbeing</h2>
            </div>
            <a href="{{ route('doctors.index') }}" class="btn btn-outline-primary btn-sm rounded-3 px-3 fw-semibold">
                All Doctors &amp; Nurses <i class="bi bi-arrow-right ms-1"></i>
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

        @if(isset($nurses) && $nurses->isNotEmpty())
            <div class="mt-5 pt-4 border-top">
                <div class="d-flex flex-wrap justify-content-between align-items-end mb-3 gap-2">
                    <div>
                        <span class="text-success fw-bold text-uppercase small" style="letter-spacing: 0.06em;">Compassionate Support</span>
                        <h4 class="mt-1 mb-0">Our Qualified Clinic Nurses</h4>
                    </div>
                    <a href="{{ route('doctors.index') }}" class="small fw-semibold text-decoration-none">
                        Meet Full Care Team <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="row g-3 g-md-4">
                    @foreach($nurses as $nurse)
                        <div class="col-sm-6 col-lg-3">
                            <div class="mc-nurse-card">
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <div class="mc-icon-box rounded-circle flex-shrink-0" style="width: 48px; height: 48px; font-size: 1.25rem; background: rgba(16, 185, 129, 0.14); color: #059669;">
                                        <i class="bi bi-heart-pulse"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <h6 class="fw-bold mb-0 text-truncate">{{ $nurse->name }}</h6>
                                        <div class="small text-success fw-semibold text-truncate">{{ $nurse->qualification }}</div>
                                    </div>
                                </div>
                                <div class="small text-secondary d-grid gap-1">
                                    <div><i class="bi bi-award text-primary me-1"></i>{{ $nurse->experience_years }} Years Experience</div>
                                    <div><i class="bi bi-clock text-primary me-1"></i>{{ $nurse->shift }}</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>

<!-- 7. Appointment Booking & 3-Step Patient Visit Experience -->
<section class="mc-section-padding mc-section-sky">
    <div class="container">
        <div class="text-center mx-auto mb-5" style="max-width: 640px;">
            <span class="mc-eyebrow mb-2">
                <i class="bi bi-calendar2-check"></i> Easy Appointment Booking
            </span>
            <h2 class="mt-1 mb-2">Simple, Calm &amp; Coordinated Care</h2>
            <p class="text-muted small mb-0">Book online in seconds with live slot availability, or walk in comfortably during clinic hours.</p>
        </div>

        <!-- Quick Interactive Appointment Finder -->
        <div class="mc-quick-book-card p-3 p-md-4 mb-5">
            <form action="{{ route('appointments.create') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label for="homeQuickDoctor" class="form-label small fw-bold mb-1">Choose Specialist Doctor</label>
                    <select id="homeQuickDoctor" name="doctor_id" class="form-select">
                        <option value="">Any Available Specialist</option>
                        @foreach($doctors as $docOption)
                            <option value="{{ $docOption->id }}">{{ $docOption->name }} — {{ $docOption->specialization }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="homeQuickDate" class="form-label small fw-bold mb-1">Preferred Visit Date</label>
                    <input id="homeQuickDate" type="date" name="date" min="{{ now()->format('Y-m-d') }}" value="{{ now()->format('Y-m-d') }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn mc-btn-primary w-100 py-2">
                        <i class="bi bi-calendar2-plus me-1"></i> Check Live Slots
                    </button>
                </div>
            </form>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="mc-journey-card">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="mc-journey-badge">01</span>
                        <i class="bi bi-calendar2-plus text-primary fs-4"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Choose Your Slot</h5>
                    <p class="small text-muted mb-0">Pick your preferred doctor and live consultation time online in moments, or walk in comfortably during clinic hours.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="mc-journey-card">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="mc-journey-badge">02</span>
                        <i class="bi bi-person-badge text-primary fs-4"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Personal Consultation</h5>
                    <p class="small text-muted mb-0">Receive attentive preliminary nurse vitals checks and an unhurried, thorough consultation with your specialist.</p>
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

<!-- 8. Patient Benefits -->
<section class="mc-section-padding mc-section-surface">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-lg-4">
                <span class="mc-eyebrow mb-2">
                    <i class="bi bi-shield-check"></i> Patient Benefits
                </span>
                <h2 class="mt-2 mb-3">Designed Around Comfort, Clarity &amp; Trust</h2>
                <p class="text-secondary small mb-4">
                    Patients enjoy seamless digital access to their appointments, prescriptions, bills, and pharmacy orders from any phone or computer.
                </p>
                @guest
                    <a href="{{ route('register') }}" class="btn mc-btn-primary">
                        <i class="bi bi-person-plus me-2"></i>Create Patient Account
                    </a>
                @else
                    <a href="{{ route('appointments.create') }}" class="btn mc-btn-primary">
                        <i class="bi bi-calendar2-check me-2"></i>Book Next Consultation
                    </a>
                @endguest
            </div>

            <div class="col-lg-8">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="mc-facility-card d-flex gap-3 align-items-start">
                            <div class="mc-icon-box flex-shrink-0" style="width: 46px; height: 46px; font-size: 1.2rem;">
                                <i class="bi bi-file-earmark-medical"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1">Digital Visit History &amp; Rx</h6>
                                <p class="small text-muted mb-0">Access your consultation records, dosage instructions, and printable prescriptions anytime in the Patient Portal.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="mc-facility-card d-flex gap-3 align-items-start">
                            <div class="mc-icon-box flex-shrink-0" style="width: 46px; height: 46px; font-size: 1.2rem; background: rgba(16, 185, 129, 0.12); color: #059669;">
                                <i class="bi bi-whatsapp"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1">Clear Bills &amp; WhatsApp Sharing</h6>
                                <p class="small text-muted mb-0">Transparent consultation, injection, and medicine billing with instant printable receipts and WhatsApp Rx summaries.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="mc-facility-card d-flex gap-3 align-items-start">
                            <div class="mc-icon-box flex-shrink-0" style="width: 46px; height: 46px; font-size: 1.2rem; background: rgba(14, 165, 164, 0.12); color: var(--mc-secondary, #0ea5a4);">
                                <i class="bi bi-bag-heart"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1">Online Healthcare Store</h6>
                                <p class="small text-muted mb-0">Order clinic-verified healthcare essentials and medicines online with seamless cart and checkout support.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="mc-facility-card d-flex gap-3 align-items-start">
                            <div class="mc-icon-box flex-shrink-0" style="width: 46px; height: 46px; font-size: 1.2rem; background: rgba(99, 102, 241, 0.12); color: #4f46e5;">
                                <i class="bi bi-stopwatch"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1">Minimal Waiting Room Time</h6>
                                <p class="small text-muted mb-0">Coordinated live tokens between reception, nursing desk, and doctors keep your visit swift and stress-free.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 9. Patient Stories / Testimonials -->
@if($testimonials->isNotEmpty())
<section class="mc-section-padding mc-section-mint">
    <div class="container">
        <div class="text-center mx-auto mb-5" style="max-width: 600px;">
            <span class="mc-eyebrow mb-2">
                <i class="bi bi-chat-quote"></i> Patient Voices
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
                            <div class="fw-bold small mc-text-heading">{{ $testimonial->patient_name }}</div>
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

<!-- 10. Contact Information & Floating Concierge CTA -->
<section class="py-5">
    <div class="container">
        <div class="mc-concierge-cta p-4 p-md-5">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="mc-eyebrow mb-3">
                        <i class="bi bi-heart-pulse-fill"></i> Caring for You Every Day
                    </span>
                    <h2 class="mb-2">Ready to Prioritize Your Health?</h2>
                    <p class="text-secondary mb-3">
                        Schedule your consultation online in seconds or speak directly with our reception team for guidance.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="mc-contact-chip"><i class="bi bi-geo-alt-fill text-primary"></i>{{ $clinicAddress }}</span>
                        <span class="mc-contact-chip"><i class="bi bi-clock-fill text-success"></i>{{ $clinicHours }}</span>
                        <a href="tel:{{ $clinicPhoneHref }}" class="mc-contact-chip text-decoration-none"><i class="bi bi-telephone-fill text-primary"></i>{{ $clinicPhone }}</a>
                        <a href="mailto:{{ $clinicEmail }}" class="mc-contact-chip text-decoration-none"><i class="bi bi-envelope-fill text-info"></i>{{ $clinicEmail }}</a>
                    </div>
                </div>
                <div class="col-lg-4 d-flex flex-wrap gap-2 justify-content-lg-end">
                    <a href="{{ route('appointments.create') }}" class="btn mc-btn-primary btn-lg px-4">
                        <i class="bi bi-calendar2-check me-2"></i>Book Your Visit
                    </a>
                    <a href="{{ route('contact.index') }}" class="btn mc-hero-btn-secondary">
                        <i class="bi bi-chat-left-text me-2 text-primary"></i>Contact Us
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
