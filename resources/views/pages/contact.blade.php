@extends('layouts.app')

@section('title', 'Contact Us - Medicare Clinic')
@section('meta_description', 'Contact Medicare Clinic for appointments, clinic timings, reception phone, emergency helpline, address, Google Maps directions, or general inquiries.')

@section('content')
<x-page-header
    title="Contact Medicare Clinic"
    subtitle="Reach our clinic reception, check operating hours, get directions, or send us an inquiry anytime."
    :breadcrumbs="['Contact Us' => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        <div class="row g-4 mb-5">
            <div class="col-lg-5">
                <div class="mc-card p-4 h-100">
                    <h4 class="mb-4">Clinic Contact Information</h4>
                    <div class="d-grid gap-4">
                        <div class="d-flex gap-3">
                            <div class="mc-icon-box"><i class="bi bi-geo-alt"></i></div>
                            <div>
                                <h6 class="mb-1">Clinic Address</h6>
                                <p class="small text-muted mb-1">120 Healthcare Avenue, Indiranagar, Bengaluru, Karnataka 560038</p>
                                <a href="https://maps.google.com/?q=Indiranagar,+Bengaluru" target="_blank" rel="noopener" class="small fw-semibold text-primary text-decoration-none">
                                    Open in Google Maps <i class="bi bi-box-arrow-up-right ms-1"></i>
                                </a>
                            </div>
                        </div>

                        <div class="d-flex gap-3">
                            <div class="mc-icon-box"><i class="bi bi-telephone"></i></div>
                            <div>
                                <h6 class="mb-1">Phone &amp; Emergency</h6>
                                <p class="small text-muted mb-0">Reception: <a href="tel:+918041238900" class="text-decoration-none">+91 80 4123 8900</a></p>
                                <p class="small text-danger fw-semibold mb-0">Emergency: <a href="tel:+918041239911" class="text-danger text-decoration-none">+91 80 4123 9911</a></p>
                                <p class="small text-success mb-0">WhatsApp: +91 98100 10001</p>
                            </div>
                        </div>

                        <div class="d-flex gap-3">
                            <div class="mc-icon-box"><i class="bi bi-envelope"></i></div>
                            <div>
                                <h6 class="mb-1">Email</h6>
                                <p class="small text-muted mb-0">
                                    <a href="mailto:care@medicareclinic.com" class="text-decoration-none">care@medicareclinic.com</a>
                                </p>
                            </div>
                        </div>

                        <div class="d-flex gap-3">
                            <div class="mc-icon-box"><i class="bi bi-clock"></i></div>
                            <div>
                                <h6 class="mb-1">Operating Hours</h6>
                                <p class="small text-muted mb-0">Mon - Sat: 08:00 AM - 08:30 PM<br>Sunday: 09:00 AM - 01:00 PM</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="mc-card p-4 p-md-5 h-100">
                    <h4 class="mb-1">Send Us a Message</h4>
                    <p class="small text-muted mb-4">Have a question about our doctors, departments, or visiting hours? Fill out the form below and our team will respond promptly.</p>

                    <form action="{{ route('contact.store') }}" method="POST">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required>
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required>
                                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Phone Number</label>
                                <input type="text" name="phone" value="{{ old('phone') }}" class="form-control @error('phone') is-invalid @enderror">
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

        <div class="mc-card overflow-hidden p-2 bg-white">
            <iframe
                src="https://www.google.com/maps?q=Indiranagar,+Bengaluru&amp;output=embed"
                title="Medicare Clinic Location Map"
                width="100%"
                height="380"
                style="border: 0; border-radius: 0.9rem; display: block;"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                allowfullscreen></iframe>
        </div>
    </div>
</section>
@endsection
