@extends('layouts.app')

@section('title', 'About Us - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic'))

@section('content')
<x-page-header
    title="About Medicare Clinic & Pharmacy"
    subtitle="Dedicated to accessible, evidence-based medical care and verified pharmacy fulfillment."
    :breadcrumbs="['About Us' => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        <div class="row g-5 align-items-center mb-5">
            <div class="col-lg-6">
                <span class="text-primary fw-bold text-uppercase small">Our Mission</span>
                <h2 class="display-6 mt-2 mb-3">Combining Compassionate Physicians with Modern Diagnostics</h2>
                <p class="text-secondary">
                    Founded with a patient-first vision, {{ $clinicSettings['clinic_name'] ?? 'Medicare Clinic & Pharmacy' }} brings together {{ $doctorCount }} specialist doctors across {{ $serviceCount }} core medical departments alongside a fully licensed medical supply and pharmacy store.
                </p>
                <p class="text-secondary mb-4">
                    We believe healthcare shouldn't feel fragmented. Patients can schedule verified appointment slots online, access their consultation history from a unified dashboard, and order prescribed equipment or medications safely with pharmacist oversight.
                </p>
                <div class="d-flex gap-3">
                    <a href="{{ route('doctors.index') }}" class="btn mc-btn-primary">Meet Our Doctors</a>
                    <a href="{{ route('contact.index') }}" class="btn btn-outline-primary rounded-3">Get In Touch</a>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="mc-card p-4 p-md-5">
                    <h4 class="mb-4">Our Core Clinical Pillars</h4>
                    <div class="d-grid gap-3">
                        <div class="d-flex gap-3">
                            <div class="mc-icon-box flex-shrink-0"><i class="bi bi-heart-pulse"></i></div>
                            <div>
                                <h6 class="mb-1">Preventive & Specialist Medicine</h6>
                                <p class="small text-muted mb-0">Personalized treatment plans backed by accurate diagnostic imaging and laboratory panels.</p>
                            </div>
                        </div>
                        <div class="d-flex gap-3">
                            <div class="mc-icon-box flex-shrink-0"><i class="bi bi-shield-check"></i></div>
                            <div>
                                <h6 class="mb-1">Strict Prescription Governance</h6>
                                <p class="small text-muted mb-0">Restricted medications are never dispatched without valid prescription upload and pharmacist verification.</p>
                            </div>
                        </div>
                        <div class="d-flex gap-3">
                            <div class="mc-icon-box flex-shrink-0"><i class="bi bi-clock-history"></i></div>
                            <div>
                                <h6 class="mb-1">Punctual Appointments</h6>
                                <p class="small text-muted mb-0">Real-time slot tracking eliminates overlap and long clinic waiting queues.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
