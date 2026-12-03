@extends('layouts.app')

@section('title', $clinicSettings['seo_facilities_title'] ?? ('Facilities - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic')))
@section('meta_description', $clinicSettings['seo_facilities_description'] ?? ($clinicSettings['seo_default_description'] ?? ''))

@section('content')
<x-page-header
    title="Clinic Facilities"
    subtitle="Modern clinical suites, diagnostics, and patient-friendly spaces designed for safety and comfort."
    :breadcrumbs="['Facilities' => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        @if($categories->isNotEmpty())
            <div class="d-flex flex-wrap gap-2 mb-4">
                <a href="{{ route('facilities.index') }}" class="btn btn-sm rounded-pill {{ ! request('category') ? 'mc-btn-primary' : 'btn-outline-primary' }}">All Facilities</a>
                @foreach($categories as $category)
                    <a href="{{ route('facilities.index', ['category' => $category]) }}" class="btn btn-sm rounded-pill {{ request('category') === $category ? 'mc-btn-primary' : 'btn-outline-primary' }}">
                        {{ $category }}
                    </a>
                @endforeach
            </div>
        @endif

        <div class="row g-4">
            @forelse($facilities as $facility)
                <div class="col-md-6">
                    <div class="mc-card mc-card-hover h-100 overflow-hidden d-flex flex-column">
                        @if($facility->image)
                            <img src="{{ $facility->image_url }}" alt="{{ $facility->title }}" loading="lazy" style="width: 100%; height: 220px; object-fit: cover;">
                        @endif
                        <div class="p-4 d-flex flex-column flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="mc-icon-box"><i class="bi {{ $facility->icon ?: 'bi-building-check' }}"></i></div>
                                @if($facility->category)
                                    <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill px-3 py-1">{{ $facility->category }}</span>
                                @endif
                            </div>
                            <h5 class="mb-2">{{ $facility->title }}</h5>
                            <p class="small text-secondary mb-2">{{ $facility->short_description }}</p>
                            @if($facility->description)
                                <p class="small text-muted mb-3 flex-grow-1">{{ $facility->description }}</p>
                            @endif
                            @if($facility->availability_info)
                                <div class="small text-primary fw-semibold pt-2 border-top mt-auto">
                                    <i class="bi bi-clock me-1"></i>{{ $facility->availability_info }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="mc-card p-5 text-center text-muted">Clinic facility details will appear here shortly.</div>
                </div>
            @endforelse
        </div>
    </div>
</section>
@endsection
