@extends('layouts.app')

@section('title', 'Appointment Confirmed - Medicare Clinic')

@section('content')
<div class="container py-5" style="max-width: 760px;">
    <div class="mc-card p-4 p-md-5 text-center">
        <div class="mc-icon-box bg-success-subtle text-success rounded-circle mx-auto mb-3" style="width: 72px; height: 72px; font-size: 2rem;">
            <i class="bi bi-calendar2-check-fill"></i>
        </div>
        <h2 class="mb-1">Appointment Submitted!</h2>
        <p class="text-muted mb-4">Your appointment request has been recorded. Please keep your reference number below.</p>

        <div class="bg-light border rounded-4 p-4 text-start mb-4">
            <div class="row g-3">
                <div class="col-sm-6">
                    <div class="small text-muted">Appointment Reference</div>
                    <div class="fw-bold fs-5 text-primary">{{ $appointment->appointment_number }}</div>
                </div>
                <div class="col-sm-6">
                    <div class="small text-muted">Status</div>
                    <span class="badge {{ $appointment->status->badgeClass() }} px-3 py-2">{{ $appointment->status->label() }}</span>
                </div>
                <div class="col-sm-6">
                    <div class="small text-muted">Doctor</div>
                    <div class="fw-bold">{{ $appointment->doctor?->name }}</div>
                    <div class="small text-muted">{{ $appointment->specialization }}</div>
                </div>
                <div class="col-sm-6">
                    <div class="small text-muted">Date & Time Slot</div>
                    <div class="fw-bold">{{ $appointment->appointment_date->format('D, d M Y') }}</div>
                    <div class="small text-primary fw-semibold">{{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</div>
                </div>
                <div class="col-sm-6">
                    <div class="small text-muted">Patient Name</div>
                    <div class="fw-semibold">{{ $appointment->patient_name }}</div>
                </div>
                <div class="col-sm-6">
                    <div class="small text-muted">Consultation Fee</div>
                    <div class="fw-bold text-success">₹{{ number_format((float) $appointment->consultation_fee, 2) }}</div>
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-center gap-3">
            <button type="button" onclick="window.print()" class="btn btn-outline-secondary rounded-3">
                <i class="bi bi-printer me-1"></i> Print Confirmation
            </button>
            @auth
                <a href="{{ route('patient.appointments') }}" class="btn mc-btn-primary">View My Appointments</a>
            @endauth
            <a href="{{ route('home') }}" class="btn btn-outline-primary rounded-3">Return Home</a>
        </div>
    </div>
</div>
@endsection
