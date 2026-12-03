@extends('layouts.admin')

@section('title', 'Contact Information - Admin Panel')
@section('page-title', 'Contact Information & Inquiries')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <p class="small text-muted mb-0">Manage your clinic address, phone numbers, Google Maps location, and social links shown on the website.</p>
    <a href="{{ route('admin.messages.index') }}" class="btn btn-outline-primary btn-sm rounded-3">
        <i class="bi bi-envelope me-1"></i>View Contact Form Messages
        @if($unreadMessagesCount > 0)
            <span class="badge bg-danger ms-1">{{ $unreadMessagesCount }}</span>
        @else
            <span class="badge bg-secondary ms-1">{{ $totalMessagesCount }}</span>
        @endif
    </a>
</div>

<form action="{{ route('admin.contact-info.update') }}" method="POST">
    @csrf
    @method('PUT')

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="mc-card p-4 mb-4">
                <h5 class="mb-3">Phone, Email &amp; Location Details</h5>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Reception Phone</label>
                        <input type="text" name="clinic_phone" value="{{ old('clinic_phone', $settings['clinic_phone'] ?? '') }}" class="form-control" placeholder="+91 80 4123 8900">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Emergency Helpline</label>
                        <input type="text" name="emergency_phone" value="{{ old('emergency_phone', $settings['emergency_phone'] ?? '') }}" class="form-control" placeholder="+91 80 4123 9911">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Clinic Email</label>
                        <input type="email" name="clinic_email" value="{{ old('clinic_email', $settings['clinic_email'] ?? '') }}" class="form-control" placeholder="care@medicareclinic.com">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">WhatsApp Number</label>
                        <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $settings['whatsapp_number'] ?? '') }}" class="form-control" placeholder="+91 98100 10001">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Clinic Address</label>
                        <textarea name="clinic_address" rows="3" class="form-control">{{ old('clinic_address', $settings['clinic_address'] ?? '') }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Operating Hours</label>
                        <input type="text" name="clinic_hours" value="{{ old('clinic_hours', $settings['clinic_hours'] ?? '') }}" class="form-control" placeholder="Mon - Sat: 08:00 AM - 08:30 PM | Sun: 09:00 AM - 01:00 PM">
                    </div>
                </div>
            </div>

            <div class="mc-card p-4">
                <h5 class="mb-3">Google Maps Integration</h5>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Google Maps Embed URL</label>
                    <input type="url" name="google_maps_embed_url" value="{{ old('google_maps_embed_url', $settings['google_maps_embed_url'] ?? '') }}" class="form-control" placeholder="https://www.google.com/maps?q=Your+Clinic+Address&output=embed">
                    <div class="form-text">Paste a Google Maps embed iframe URL (from Google Maps → Share → Embed a map) to display an interactive map on the Contact Us page.</div>
                </div>
                <div>
                    <label class="form-label fw-semibold">Google Maps Directions Link</label>
                    <input type="url" name="google_maps_link" value="{{ old('google_maps_link', $settings['google_maps_link'] ?? '') }}" class="form-control" placeholder="https://maps.google.com/?q=...">
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="mc-card p-4 mb-4">
                <h5 class="mb-3">Social Media Profiles (Optional)</h5>
                <div class="d-grid gap-3">
                    <div>
                        <label class="form-label small fw-semibold"><i class="bi bi-facebook text-primary me-1"></i>Facebook URL</label>
                        <input type="url" name="social_facebook" value="{{ old('social_facebook', $settings['social_facebook'] ?? '') }}" class="form-control" placeholder="https://facebook.com/...">
                    </div>
                    <div>
                        <label class="form-label small fw-semibold"><i class="bi bi-instagram text-danger me-1"></i>Instagram URL</label>
                        <input type="url" name="social_instagram" value="{{ old('social_instagram', $settings['social_instagram'] ?? '') }}" class="form-control" placeholder="https://instagram.com/...">
                    </div>
                    <div>
                        <label class="form-label small fw-semibold"><i class="bi bi-linkedin text-primary me-1"></i>LinkedIn URL</label>
                        <input type="url" name="social_linkedin" value="{{ old('social_linkedin', $settings['social_linkedin'] ?? '') }}" class="form-control" placeholder="https://linkedin.com/...">
                    </div>
                    <div>
                        <label class="form-label small fw-semibold"><i class="bi bi-youtube text-danger me-1"></i>YouTube URL</label>
                        <input type="url" name="social_youtube" value="{{ old('social_youtube', $settings['social_youtube'] ?? '') }}" class="form-control" placeholder="https://youtube.com/...">
                    </div>
                </div>
            </div>

            <button type="submit" class="btn mc-btn-primary w-100 py-2">
                <i class="bi bi-check-lg me-1"></i>Save Contact Information
            </button>
        </div>
    </div>
</form>
@endsection
