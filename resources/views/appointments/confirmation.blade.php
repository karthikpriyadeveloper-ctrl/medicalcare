@extends('layouts.app')

@section('title', 'Appointment Request Received - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic'))

@section('content')
<section class="mc-section-padding">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div class="mc-card p-4 p-md-5 text-center">
                    <div class="mc-icon-box mx-auto mb-3 bg-success-subtle text-success" style="width: 68px; height: 68px; font-size: 2rem;">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <h2 class="mb-2">Appointment Request Received</h2>
                    <p class="text-muted mb-4">Thank you, {{ $appointment->patient_name }}. Our clinic team has received your request and will contact you shortly to confirm.</p>

                    <div class="text-start border rounded-4 p-4 bg-light-subtle mb-4 small">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <div class="text-muted">Reference Number</div>
                                <div class="fw-bold text-primary fs-6">{{ $appointment->appointment_number }}</div>
                            </div>
                            <div class="col-sm-6">
                                <div class="text-muted">Status</div>
                                <span class="badge {{ $appointment->status->badgeClass() }} rounded-pill">{{ $appointment->status->label() }}</span>
                            </div>
                            <div class="col-sm-6">
                                <div class="text-muted">Selected Doctor</div>
                                <div class="fw-semibold">{{ $appointment->doctor?->name ?? 'Clinic Doctor' }}</div>
                                <div class="text-muted">{{ $appointment->specialization }}</div>
                            </div>
                            <div class="col-sm-6">
                                <div class="text-muted">Preferred Date &amp; Time</div>
                                <div class="fw-semibold">{{ $appointment->appointment_date?->format('d M Y') }}</div>
                                <div class="text-muted">{{ $appointment->display_time }}</div>
                            </div>
                            <div class="col-sm-6">
                                <div class="text-muted">Phone</div>
                                <div class="fw-semibold">{{ $appointment->patient_phone }}</div>
                            </div>
                            <div class="col-sm-6">
                                <div class="text-muted">Email</div>
                                <div class="fw-semibold">{{ $appointment->patient_email }}</div>
                            </div>
                            @if($appointment->symptoms)
                                <div class="col-12 border-top pt-2">
                                    <div class="text-muted">Message</div>
                                    <div>{{ $appointment->symptoms }}</div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-center gap-3">
                        <a href="{{ route('home') }}" class="btn mc-btn-primary px-4">Return to Home</a>
                        <a href="{{ route('doctors.index') }}" class="btn btn-outline-primary rounded-3 px-4">Browse Doctors</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
