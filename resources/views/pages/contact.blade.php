@extends('layouts.app')

@section('title', 'Contact Us - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic'))

@section('content')
<x-page-header
    title="Contact Medicare Clinic"
    subtitle="Reach our care coordinators, pharmacy desk, or support team anytime."
    :breadcrumbs="['Contact Us' => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="mc-card p-4 h-100">
                    <h4 class="mb-4">Clinic Information</h4>
                    <div class="d-grid gap-4">
                        <div class="d-flex gap-3">
                            <div class="mc-icon-box flex-shrink-0"><i class="bi bi-geo-alt"></i></div>
                            <div>
                                <h6 class="mb-1">Clinic Address</h6>
                                <p class="small text-muted mb-0">{{ $clinicSettings['clinic_address'] ?? '120 Healthcare Avenue, Indiranagar, Bengaluru, Karnataka 560038' }}</p>
                            </div>
                        </div>
                        <div class="d-flex gap-3">
                            <div class="mc-icon-box flex-shrink-0"><i class="bi bi-telephone"></i></div>
                            <div>
                                <h6 class="mb-1">Phone & Emergency</h6>
                                <p class="small text-muted mb-0">Reception: {{ $clinicSettings['clinic_phone'] ?? '+91 80 4123 8900' }}</p>
                                <p class="small text-danger fw-semibold mb-0">24/7 Emergency: {{ $clinicSettings['emergency_phone'] ?? '+91 80 4123 9911' }}</p>
                            </div>
                        </div>
                        <div class="d-flex gap-3">
                            <div class="mc-icon-box flex-shrink-0"><i class="bi bi-envelope"></i></div>
                            <div>
                                <h6 class="mb-1">Email Support</h6>
                                <p class="small text-muted mb-0">{{ $clinicSettings['clinic_email'] ?? 'care@medicareclinic.com' }}</p>
                            </div>
                        </div>
                        <div class="d-flex gap-3">
                            <div class="mc-icon-box flex-shrink-0"><i class="bi bi-clock"></i></div>
                            <div>
                                <h6 class="mb-1">Operating Hours</h6>
                                <p class="small text-muted mb-0">{{ $clinicSettings['clinic_hours'] ?? 'Mon - Sat: 08:00 AM - 09:00 PM' }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="mc-card p-4 p-md-5">
                    <h4 class="mb-1">Send Us a Message</h4>
                    <p class="small text-muted mb-4">Have a question about appointments, medical equipment, or prescription verification? Fill out the form below.</p>

                    <form action="{{ route('contact.store') }}" method="POST">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" value="{{ old('name', auth()->user()?->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" class="form-control @error('email') is-invalid @enderror" required>
                                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Phone Number</label>
                                <input type="text" name="phone" value="{{ old('phone', auth()->user()?->phone) }}" class="form-control @error('phone') is-invalid @enderror">
                                @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Subject <span class="text-danger">*</span></label>
                                <input type="text" name="subject" value="{{ old('subject') }}" class="form-control @error('subject') is-invalid @enderror" required>
                                @error('subject') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Message <span class="text-danger">*</span></label>
                                <textarea name="message" rows="5" class="form-control @error('message') is-invalid @enderror" required>{{ old('message') }}</textarea>
                                @error('message') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn mc-btn-primary px-4">
                                    <i class="bi bi-send me-2"></i>Send Message
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
