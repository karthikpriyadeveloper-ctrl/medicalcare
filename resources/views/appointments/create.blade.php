@extends('layouts.app')

@section('title', $clinicSettings['seo_appointment_title'] ?? ('Request Appointment - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic')))
@section('meta_description', $clinicSettings['seo_appointment_description'] ?? ($clinicSettings['seo_default_description'] ?? ''))

@section('content')
<x-page-header
    title="Request an Appointment"
    subtitle="Choose your preferred doctor, date, and time. Our clinic desk will confirm your consultation shortly."
    :breadcrumbs="['Appointment Request' => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="mc-card p-4 p-md-5">
                    <h4 class="mb-1">Appointment Request Form</h4>
                    <p class="small text-muted mb-4">Fill in your contact details and preferred consultation timing below.</p>

                    <form action="{{ route('appointments.store') }}" method="POST">
                        @csrf
                        @if($selectedServiceId)
                            <input type="hidden" name="service_id" value="{{ $selectedServiceId }}">
                        @endif

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Patient Name <span class="text-danger">*</span></label>
                                <input type="text" name="patient_name" value="{{ old('patient_name') }}" class="form-control @error('patient_name') is-invalid @enderror" placeholder="Full name" required>
                                @error('patient_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Phone Number <span class="text-danger">*</span></label>
                                <input type="text" name="patient_phone" value="{{ old('patient_phone') }}" class="form-control @error('patient_phone') is-invalid @enderror" placeholder="+91 98XXX XXXXX" required>
                                @error('patient_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="patient_email" value="{{ old('patient_email') }}" class="form-control @error('patient_email') is-invalid @enderror" placeholder="you@example.com" required>
                                @error('patient_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Select Doctor <span class="text-danger">*</span></label>
                                <select name="doctor_id" class="form-select @error('doctor_id') is-invalid @enderror" required>
                                    <option value="">-- Choose a Doctor --</option>
                                    @foreach($doctors as $doctor)
                                        <option value="{{ $doctor->id }}" @selected((string) old('doctor_id', $selectedDoctorId) === (string) $doctor->id)>
                                            {{ $doctor->name }} — {{ $doctor->specialization }} ({{ $doctor->available_time }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('doctor_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Preferred Date <span class="text-danger">*</span></label>
                                <input type="date" name="appointment_date" min="{{ now()->toDateString() }}" value="{{ old('appointment_date', now()->addDay()->toDateString()) }}" class="form-control @error('appointment_date') is-invalid @enderror" required>
                                @error('appointment_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Preferred Time <span class="text-danger">*</span></label>
                                <select name="appointment_time" class="form-select @error('appointment_time') is-invalid @enderror" required>
                                    <option value="">-- Choose Preferred Time --</option>
                                    @foreach($timeOptions as $slot)
                                        <option value="{{ $slot['value'] }}" @selected(old('appointment_time') === $slot['value'])>
                                            {{ $slot['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('appointment_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold">Message / Symptoms (Optional)</label>
                                <textarea name="message" rows="4" class="form-control @error('message') is-invalid @enderror" placeholder="Briefly describe your reason for visiting or any questions...">{{ old('message') }}</textarea>
                                @error('message') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12 pt-2">
                                <button type="submit" class="btn mc-btn-primary btn-lg px-4">
                                    <i class="bi bi-calendar2-check me-2"></i>Submit Appointment Request
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="mc-card p-4 mb-4">
                    <h5 class="mb-3">Clinic Desk Information</h5>
                    <div class="d-grid gap-3 small">
                        @if(! empty($clinicSettings['clinic_hours']))
                            <div class="d-flex gap-3">
                                <div class="mc-icon-box"><i class="bi bi-clock"></i></div>
                                <div>
                                    <div class="fw-bold">Operating Hours</div>
                                    <div class="text-muted">{{ $clinicSettings['clinic_hours'] }}</div>
                                </div>
                            </div>
                        @endif
                        @if(! empty($clinicSettings['clinic_phone']))
                            <div class="d-flex gap-3">
                                <div class="mc-icon-box"><i class="bi bi-telephone"></i></div>
                                <div>
                                    <div class="fw-bold">Appointment Desk</div>
                                    <div class="text-muted">{{ $clinicSettings['clinic_phone'] }}</div>
                                </div>
                            </div>
                        @endif
                        @if(! empty($clinicSettings['emergency_phone']))
                            <div class="d-flex gap-3">
                                <div class="mc-icon-box text-danger bg-danger-subtle"><i class="bi bi-heart-pulse"></i></div>
                                <div>
                                    <div class="fw-bold text-danger">Emergency Helpline</div>
                                    <div class="text-muted">{{ $clinicSettings['emergency_phone'] }}</div>
                                </div>
                            </div>
                        @endif
                        @if(! empty($clinicSettings['clinic_address']))
                            <div class="d-flex gap-3">
                                <div class="mc-icon-box"><i class="bi bi-geo-alt"></i></div>
                                <div>
                                    <div class="fw-bold">Address</div>
                                    <div class="text-muted">{{ $clinicSettings['clinic_address'] }}</div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="mc-card p-4 bg-primary-subtle bg-opacity-50 border-primary-subtle">
                    <h6 class="fw-bold text-primary mb-2"><i class="bi bi-info-circle me-1"></i>How Confirmation Works</h6>
                    <p class="small text-secondary mb-0">
                        After you submit this request, our clinic administrator reviews your preferred timing and confirms your visit by phone or email. No login or account registration is required.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
