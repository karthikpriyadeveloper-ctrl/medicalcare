@extends('layouts.app')

@section('title', $clinicSettings['seo_departments_title'] ?? ('Departments - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic')))
@section('meta_description', $clinicSettings['seo_departments_description'] ?? ($clinicSettings['seo_default_description'] ?? ''))

@section('content')
<x-page-header
    title="Clinical Departments"
    subtitle="Coordinated multi-specialty departments supporting comprehensive family and specialist care."
    :breadcrumbs="['Departments' => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        <div class="row g-4">
            @forelse($departments as $dept)
                <div class="col-md-6 col-lg-4">
                    <div class="mc-card mc-card-hover h-100 overflow-hidden d-flex flex-column">
                        @if($dept->image)
                            <img src="{{ $dept->image_url }}" alt="{{ $dept->name }}" loading="lazy" style="width: 100%; height: 180px; object-fit: cover;">
                        @endif
                        <div class="p-4 d-flex flex-column flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="mc-icon-box"><i class="bi {{ $dept->icon ?: 'bi-hospital' }}"></i></div>
                                <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill px-3 py-1">
                                    {{ $dept->doctors_count }} {{ Str::plural('Doctor', $dept->doctors_count) }}
                                </span>
                            </div>
                            <h5 class="mb-2">{{ $dept->name }}</h5>
                            <p class="small text-muted mb-3 flex-grow-1">{{ $dept->description ?: 'Specialized outpatient diagnosis, consultation, and follow-up care.' }}</p>
                            @if($dept->specializations->isNotEmpty())
                                <div class="d-flex flex-wrap gap-1 mb-3">
                                    @foreach($dept->specializations->take(3) as $spec)
                                        <span class="badge bg-light text-secondary border rounded-pill">{{ $spec->name }}</span>
                                    @endforeach
                                </div>
                            @endif
                            <a href="{{ route('departments.show', $dept->slug) }}" class="btn btn-outline-primary btn-sm rounded-3 mt-auto">
                                View Department <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="mc-card p-5 text-center text-muted">Departments will be listed here shortly.</div>
                </div>
            @endforelse
        </div>
    </div>
</section>
@endsection
