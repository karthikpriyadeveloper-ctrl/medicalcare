@extends('layouts.app')

@section('title', 'About Us - Medicare Clinic')
@section('meta_description', 'Learn about Medicare Clinic, our mission, vision, experienced doctors, modern facilities, and commitment to ethical, patient-first healthcare.')

@section('content')
<x-page-header
    title="About Medicare Clinic"
    subtitle="Dedicated to accessible, ethical, and evidence-based medical care for individuals and families."
    :breadcrumbs="['About Us' => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        <div class="row g-5 align-items-center mb-5">
            <div class="col-lg-6">
                <span class="text-primary fw-bold text-uppercase small">Our Story</span>
                <h2 class="display-6 mt-2 mb-3">Combining Compassionate Physicians with Modern Clinical Excellence</h2>
                <p class="text-secondary">
                    Founded with a patient-first vision, Medicare Clinic brings together experienced specialists, modern diagnostics, and warm outpatient care under one roof.
                </p>
                <p class="text-secondary mb-4">
                    From routine preventive health checkups and pediatric vaccinations to chronic care management for heart health, diabetes, skin, and orthopedic wellness, our physicians take time to listen, explain clearly, and guide every patient toward lasting recovery.
                </p>

                <div class="row g-3 mb-4">
                    <div class="col-6 col-sm-3">
                        <div class="p-3 rounded-3 bg-white border text-center">
                            <div class="fs-5 fw-extrabold text-primary">{{ $doctorCount }}</div>
                            <div class="small text-muted">Doctors</div>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="p-3 rounded-3 bg-white border text-center">
                            <div class="fs-5 fw-extrabold text-primary">{{ $departmentCount }}</div>
                            <div class="small text-muted">Departments</div>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="p-3 rounded-3 bg-white border text-center">
                            <div class="fs-5 fw-extrabold text-primary">{{ $serviceCount }}</div>
                            <div class="small text-muted">Services</div>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="p-3 rounded-3 bg-white border text-center">
                            <div class="fs-5 fw-extrabold text-primary">{{ $facilityCount }}</div>
                            <div class="small text-muted">Facilities</div>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-3">
                    <a href="{{ route('doctors.index') }}" class="btn mc-btn-primary">Meet Our Doctors</a>
                    <a href="{{ route('appointments.create') }}" class="btn btn-outline-primary rounded-3">Request Appointment</a>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="mc-card p-4 h-100">
                            <div class="mc-icon-box mb-3"><i class="bi bi-bullseye"></i></div>
                            <h5 class="mb-2">Our Mission</h5>
                            <p class="small text-muted mb-0">
                                To deliver timely, transparent, and evidence-based healthcare with dignity and empathy for every patient who walks through our doors.
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mc-card p-4 h-100">
                            <div class="mc-icon-box mb-3"><i class="bi bi-eye"></i></div>
                            <h5 class="mb-2">Our Vision</h5>
                            <p class="small text-muted mb-0">
                                To be the most trusted neighborhood multi-specialty clinic recognized for clinical integrity, modern facilities, and lifelong patient relationships.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Why Choose Us / Core Clinical Pillars -->
        <div class="text-center mx-auto mb-4" style="max-width: 640px;">
            <span class="text-primary fw-bold text-uppercase small">Our Core Values</span>
            <h3 class="mt-1 mb-0">What Sets Medicare Clinic Apart</h3>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="mc-card p-4 h-100">
                    <div class="mc-icon-box mb-3"><i class="bi bi-heart-pulse"></i></div>
                    <h5 class="mb-2">Experienced Specialists</h5>
                    <p class="small text-muted mb-0">Qualified physicians across key clinical specialties delivering accurate diagnoses and practical, understandable treatment plans.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="mc-card p-4 h-100">
                    <div class="mc-icon-box mb-3"><i class="bi bi-shield-check"></i></div>
                    <h5 class="mb-2">Modern Diagnostic Care</h5>
                    <p class="small text-muted mb-0">Well-equipped examination rooms, ECG screening, sample collection, and sterile outpatient procedure suites maintained to hospital standards.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="mc-card p-4 h-100">
                    <div class="mc-icon-box mb-3"><i class="bi bi-people"></i></div>
                    <h5 class="mb-2">Patient-Centered Experience</h5>
                    <p class="small text-muted mb-0">Simple online appointment requests, respectful communication, minimal waiting times, and clear follow-up support for every family member.</p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
