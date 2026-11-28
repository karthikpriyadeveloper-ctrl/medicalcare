@extends('layouts.app')

@section('title', $service->title . ' - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic'))

@section('content')
<x-page-header
    :title="$service->title"
    :subtitle="$service->short_description"
    :breadcrumbs="['Services' => route('services.index'), $service->title => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="mc-card p-4 p-md-5 mb-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 pb-3 border-bottom">
                        <div class="d-flex align-items-center gap-3">
                            <div class="mc-icon-box"><i class="bi {{ $service->icon ?: 'bi-heart-pulse' }}"></i></div>
                            <div>
                                <div class="small text-primary fw-bold">{{ $service->department ?? 'Clinical Department' }}</div>
                                <h3 class="mb-0">{{ $service->title }}</h3>
                            </div>
                        </div>
                        @if($service->price)
                            <div class="text-end">
                                <div class="small text-muted">Starting Fee</div>
                                <div class="fs-4 fw-bold text-success">₹{{ number_format((float) $service->price, 2) }}</div>
                            </div>
                        @endif
                    </div>

                    <div class="text-secondary mb-4" style="white-space: pre-line;">{{ $service->description }}</div>

                    <div class="d-flex flex-wrap gap-3">
                        <a href="{{ route('appointments.create', ['service_id' => $service->id, 'specialization' => $service->department]) }}" class="btn mc-btn-primary">
                            <i class="bi bi-calendar2-check me-2"></i>Book This Treatment
                        </a>
                        <a href="{{ route('contact.index') }}" class="btn btn-outline-primary rounded-3">Ask a Specialist</a>
                    </div>
                </div>

                @if($specialists->isNotEmpty())
                    <h4 class="mb-3">Department Specialists</h4>
                    <div class="row g-4">
                        @foreach($specialists as $doctor)
                            <div class="col-md-6">
                                <x-doctor-card :doctor="$doctor" />
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="col-lg-4">
                <div class="mc-card p-4 mb-4">
                    <h5 class="mb-3">Service Summary</h5>
                    <ul class="list-unstyled small d-grid gap-2 mb-0">
                        <li><i class="bi bi-building text-primary me-2"></i><strong>Department:</strong> {{ $service->department ?? 'General Clinic' }}</li>
                        @if($service->duration)
                            <li><i class="bi bi-stopwatch text-primary me-2"></i><strong>Typical Duration:</strong> {{ $service->duration }}</li>
                        @endif
                        <li><i class="bi bi-currency-rupee text-primary me-2"></i><strong>Consultation Fee:</strong> {{ $service->price ? '₹' . number_format((float) $service->price, 2) : 'On Consultation' }}</li>
                    </ul>
                </div>

                <div class="mc-card p-4">
                    <h5 class="mb-3">Other Services</h5>
                    <div class="list-group list-group-flush">
                        @foreach($otherServices as $other)
                            <a href="{{ route('services.show', $other->slug) }}" class="list-group-item list-group-item-action px-0 d-flex justify-content-between align-items-center">
                                <span><i class="bi {{ $other->icon ?: 'bi-heart-pulse' }} text-primary me-2"></i>{{ $other->title }}</span>
                                <i class="bi bi-chevron-right small text-muted"></i>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
