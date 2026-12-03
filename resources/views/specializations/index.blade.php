@extends('layouts.app')

@section('title', $clinicSettings['seo_specializations_title'] ?? ('Specializations - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic')))
@section('meta_description', $clinicSettings['seo_specializations_description'] ?? ($clinicSettings['seo_default_description'] ?? ''))

@section('content')
<x-page-header
    title="Medical Specializations"
    subtitle="Focused clinical specialties delivered by qualified physicians for accurate diagnosis and treatment."
    :breadcrumbs="['Specializations' => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        <div class="row g-4">
            @forelse($specializations as $spec)
                <div class="col-md-6 col-lg-4">
                    <div class="mc-card mc-card-hover p-4 h-100 d-flex flex-column">
                        @if($spec->image)
                            <img src="{{ $spec->image_url }}" alt="{{ $spec->name }}" loading="lazy" class="rounded-3 mb-3" style="width: 100%; height: 160px; object-fit: cover;">
                        @endif
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="mc-icon-box"><i class="bi {{ $spec->icon ?: 'bi-heart-pulse' }}"></i></div>
                            @if($spec->department)
                                <a href="{{ route('departments.show', $spec->department->slug) }}" class="badge bg-primary-subtle text-primary-emphasis text-decoration-none rounded-pill px-3 py-1">
                                    {{ $spec->department->name }}
                                </a>
                            @endif
                        </div>
                        <h5 class="mb-2">{{ $spec->name }}</h5>
                        <p class="small text-muted mb-4 flex-grow-1">{{ $spec->description ?: 'Dedicated outpatient consultation and personalized medical care.' }}</p>
                        <div class="d-flex gap-2 mt-auto">
                            <a href="{{ route('doctors.index', ['specialization' => $spec->name]) }}" class="btn btn-outline-primary btn-sm rounded-3 flex-grow-1">Find Doctors</a>
                            <a href="{{ route('appointments.create') }}" class="btn mc-btn-primary btn-sm flex-grow-1">Book Visit</a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="mc-card p-5 text-center text-muted">Specializations will be listed here shortly.</div>
                </div>
            @endforelse
        </div>
    </div>
</section>
@endsection
