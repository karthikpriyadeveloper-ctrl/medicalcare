@extends('layouts.app')

@section('title', $clinicSettings['seo_about_title'] ?? ('About Us - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic')))
@section('meta_description', $clinicSettings['seo_about_description'] ?? ($clinicSettings['seo_default_description'] ?? ''))

@section('content')
<x-page-header
    :title="$clinicSettings['about_page_title'] ?: ('About ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic'))"
    :subtitle="$clinicSettings['about_page_subtitle'] ?? ''"
    :breadcrumbs="['About Us' => null]"
/>

@php($aboutImage = \App\Services\MediaStorageService::resolveOptionalUrl($clinicSettings['about_image'] ?? null))

<section class="mc-section-padding">
    <div class="container">
        <div class="row g-5 align-items-center mb-5">
            <div class="col-lg-6">
                <span class="text-primary fw-bold text-uppercase small">Our Story</span>
                <h2 class="display-6 mt-2 mb-3">{{ $clinicSettings['about_heading'] ?? '' }}</h2>
                <div class="text-secondary mb-4">
                    {!! nl2br(e($clinicSettings['about_story'] ?? '')) !!}
                </div>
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
                @if($aboutImage)
                    <div class="mc-card p-2 bg-white mb-4">
                        <img src="{{ $aboutImage }}" alt="{{ $clinicSettings['clinic_name'] ?? 'Medicare Clinic' }}" class="img-fluid rounded-4 w-100" style="max-height: 360px; object-fit: cover;">
                    </div>
                @endif
                <div class="row g-3">
                    @if(! empty($clinicSettings['about_mission']))
                        <div class="col-md-6">
                            <div class="mc-card p-4 h-100">
                                <div class="mc-icon-box mb-3"><i class="bi bi-bullseye"></i></div>
                                <h5 class="mb-2">Our Mission</h5>
                                <p class="small text-muted mb-0">{{ $clinicSettings['about_mission'] }}</p>
                            </div>
                        </div>
                    @endif
                    @if(! empty($clinicSettings['about_vision']))
                        <div class="col-md-6">
                            <div class="mc-card p-4 h-100">
                                <div class="mc-icon-box mb-3"><i class="bi bi-eye"></i></div>
                                <h5 class="mb-2">Our Vision</h5>
                                <p class="small text-muted mb-0">{{ $clinicSettings['about_vision'] }}</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Core Clinical Pillars -->
        <div class="row g-4">
            @foreach([
                ['icon' => 'bi-heart-pulse', 't' => 'about_pillar_1_title', 'd' => 'about_pillar_1_text'],
                ['icon' => 'bi-shield-check', 't' => 'about_pillar_2_title', 'd' => 'about_pillar_2_text'],
                ['icon' => 'bi-people', 't' => 'about_pillar_3_title', 'd' => 'about_pillar_3_text'],
            ] as $pillar)
                @if(! empty($clinicSettings[$pillar['t']]))
                    <div class="col-md-4">
                        <div class="mc-card p-4 h-100">
                            <div class="mc-icon-box mb-3"><i class="bi {{ $pillar['icon'] }}"></i></div>
                            <h5 class="mb-2">{{ $clinicSettings[$pillar['t']] }}</h5>
                            <p class="small text-muted mb-0">{{ $clinicSettings[$pillar['d']] ?? '' }}</p>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </div>
</section>
@endsection
