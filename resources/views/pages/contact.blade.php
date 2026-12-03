@extends('layouts.app')

@section('title', $clinicSettings['seo_contact_title'] ?? ('Contact Us - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic')))
@section('meta_description', $clinicSettings['seo_contact_description'] ?? ($clinicSettings['seo_default_description'] ?? ''))

@section('content')
<x-page-header
    :title="'Contact ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic')"
    subtitle="Reach our clinic reception, check operating hours, get directions, or send us a message."
    :breadcrumbs="['Contact Us' => null]"
/>

@php
    $mapsEmbed = trim((string) ($clinicSettings['google_maps_embed_url'] ?? ''));
    $isSafeMapEmbed = $mapsEmbed !== '' && preg_match('#^https://(www\.)?google\.[a-z.]+/maps#i', $mapsEmbed) === 1;
    $mapsLink = trim((string) ($clinicSettings['google_maps_link'] ?? ''));
@endphp

<section class="mc-section-padding">
    <div class="container">
        <div class="row g-4 mb-5">
            <div class="col-lg-5">
                <div class="mc-card p-4 h-100">
                    <h4 class="mb-4">Clinic Contact Information</h4>
                    <div class="d-grid gap-4">
                        @if(! empty($clinicSettings['clinic_address']))
                            <div class="d-flex gap-3">
                                <div class="mc-icon-box"><i class="bi bi-geo-alt"></i></div>
                                <div>
                                    <h6 class="mb-1">Clinic Address</h6>
                                    <p class="small text-muted mb-1">{{ $clinicSettings['clinic_address'] }}</p>
                                    @if($mapsLink !== '')
                                        <a href="{{ $mapsLink }}" target="_blank" rel="noopener" class="small fw-semibold text-primary text-decoration-none">
                                            Open in Google Maps <i class="bi bi-box-arrow-up-right ms-1"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endif

                        @if(! empty($clinicSettings['clinic_phone']) || ! empty($clinicSettings['emergency_phone']))
                            <div class="d-flex gap-3">
                                <div class="mc-icon-box"><i class="bi bi-telephone"></i></div>
                                <div>
                                    <h6 class="mb-1">Phone &amp; Emergency</h6>
                                    @if(! empty($clinicSettings['clinic_phone']))
                                        <p class="small text-muted mb-0">Reception: <a href="tel:{{ preg_replace('/[^+\d]/', '', $clinicSettings['clinic_phone']) }}" class="text-decoration-none">{{ $clinicSettings['clinic_phone'] }}</a></p>
                                    @endif
                                    @if(! empty($clinicSettings['emergency_phone']))
                                        <p class="small text-danger fw-semibold mb-0">Emergency: <a href="tel:{{ preg_replace('/[^+\d]/', '', $clinicSettings['emergency_phone']) }}" class="text-danger text-decoration-none">{{ $clinicSettings['emergency_phone'] }}</a></p>
                                    @endif
                                    @if(! empty($clinicSettings['whatsapp_number']))
                                        <p class="small text-success mb-0">WhatsApp: {{ $clinicSettings['whatsapp_number'] }}</p>
                                    @endif
                                </div>
                            </div>
                        @endif

                        @if(! empty($clinicSettings['clinic_email']))
                            <div class="d-flex gap-3">
                                <div class="mc-icon-box"><i class="bi bi-envelope"></i></div>
                                <div>
                                    <h6 class="mb-1">Email</h6>
                                    <p class="small text-muted mb-0">
                                        <a href="mailto:{{ $clinicSettings['clinic_email'] }}" class="text-decoration-none">{{ $clinicSettings['clinic_email'] }}</a>
                                    </p>
                                </div>
                            </div>
                        @endif

                        @if(! empty($clinicSettings['clinic_hours']))
                            <div class="d-flex gap-3">
                                <div class="mc-icon-box"><i class="bi bi-clock"></i></div>
                                <div>
                                    <h6 class="mb-1">Operating Hours</h6>
                                    <p class="small text-muted mb-0">{{ $clinicSettings['clinic_hours'] }}</p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="mc-card p-4 p-md-5 h-100">
                    <h4 class="mb-1">Send Us a Message</h4>
                    <p class="small text-muted mb-4">Have a question about our doctors, departments, or visiting hours? Write to us below.</p>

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

        @if($isSafeMapEmbed)
            <div class="mc-card overflow-hidden p-2 bg-white">
                <iframe
                    src="{{ $mapsEmbed }}"
                    title="Clinic Location Map"
                    width="100%"
                    height="380"
                    style="border: 0; border-radius: 0.9rem; display: block;"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    allowfullscreen></iframe>
            </div>
        @endif
    </div>
</section>
@endsection
