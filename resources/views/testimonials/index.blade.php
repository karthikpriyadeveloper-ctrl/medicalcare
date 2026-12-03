@extends('layouts.app')

@section('title', $clinicSettings['seo_testimonials_title'] ?? ('Patient Testimonials - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic')))
@section('meta_description', $clinicSettings['seo_testimonials_description'] ?? ($clinicSettings['seo_default_description'] ?? ''))

@section('content')
<x-page-header
    title="Patient Testimonials"
    subtitle="Real experiences shared by patients and families cared for by our medical team."
    :breadcrumbs="['Testimonials' => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        @if($totalCount > 0)
            <div class="mc-card p-4 mb-5 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="display-5 fw-extrabold text-primary mb-0">{{ number_format($averageRating, 1) }}</div>
                    <div>
                        <div class="text-warning fs-5">
                            @for($i = 1; $i <= 5; $i++)
                                <i class="bi {{ $i <= round($averageRating) ? 'bi-star-fill' : 'bi-star' }}"></i>
                            @endfor
                        </div>
                        <div class="small text-muted">Based on {{ $totalCount }} verified patient {{ Str::plural('review', $totalCount) }}</div>
                    </div>
                </div>
                <a href="{{ route('appointments.create') }}" class="btn mc-btn-primary">
                    <i class="bi bi-calendar2-check me-2"></i>Request an Appointment
                </a>
            </div>
        @endif

        <div class="row g-4">
            @forelse($testimonials as $testimonial)
                <div class="col-md-6 col-lg-4">
                    <div class="mc-card p-4 h-100 d-flex flex-column">
                        <div class="text-warning mb-3">
                            @for($i = 1; $i <= 5; $i++)
                                <i class="bi {{ $i <= $testimonial->rating ? 'bi-star-fill' : 'bi-star' }}"></i>
                            @endfor
                        </div>
                        <p class="text-secondary flex-grow-1 mb-4">"{{ $testimonial->message }}"</p>
                        <div class="d-flex align-items-center gap-3 pt-3 border-top">
                            @if($testimonial->avatar_url)
                                <img src="{{ $testimonial->avatar_url }}" alt="{{ $testimonial->patient_name }}" class="rounded-circle border" style="width: 44px; height: 44px; object-fit: cover;">
                            @else
                                <span class="rounded-circle bg-primary-subtle text-primary fw-bold d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                                    {{ strtoupper(substr($testimonial->patient_name, 0, 1)) }}
                                </span>
                            @endif
                            <div>
                                <div class="fw-bold">{{ $testimonial->patient_name }}</div>
                                @if($testimonial->patient_title)
                                    <div class="small text-muted">{{ $testimonial->patient_title }}</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="mc-card p-5 text-center text-muted">Patient testimonials will appear here shortly.</div>
                </div>
            @endforelse
        </div>

        <div class="mt-4 d-flex justify-content-center">{{ $testimonials->links() }}</div>
    </div>
</section>
@endsection
