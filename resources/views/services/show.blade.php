@extends('layouts.app')

@section('title', $service->title . ' - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic'))
@section('meta_description', Str::limit($service->short_description, 160))

@section('content')
<x-page-header
    :title="$service->title"
    :subtitle="$service->short_description"
    :breadcrumbs="['Services' => route('services.index'), $service->title => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        <div class="row g-4 mb-5">
            <div class="col-lg-8">
                <div class="mc-card p-4 p-md-5">
                    @if($service->image)
                        <img src="{{ $service->image_url }}" alt="{{ $service->title }}" class="img-fluid rounded-4 mb-4 w-100" style="max-height: 360px; object-fit: cover;">
                    @endif
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        @if($service->department)
                            <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill px-3 py-2">{{ $service->department }}</span>
                        @endif
                        @if($service->duration)
                            <span class="badge bg-light text-dark border rounded-pill px-3 py-2"><i class="bi bi-clock me-1 text-primary"></i>{{ $service->duration }}</span>
                        @endif
                    </div>
                    <h3 class="mb-3">About This Service</h3>
                    <div class="text-secondary">
                        {!! nl2br(e($service->description)) !!}
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="mc-card p-4 sticky-top" style="top: 96px;">
                    <h5 class="mb-3">Service Summary</h5>
                    <div class="d-grid gap-2 small mb-4">
                        @if($service->department)
                            <div class="d-flex justify-content-between py-2 border-bottom">
                                <span class="text-muted">Department</span>
                                <strong>{{ $service->department }}</strong>
                            </div>
                        @endif
                        @if($service->duration)
                            <div class="d-flex justify-content-between py-2 border-bottom">
                                <span class="text-muted">Typical Duration</span>
                                <strong>{{ $service->duration }}</strong>
                            </div>
                        @endif
                        @if($service->price !== null)
                            <div class="d-flex justify-content-between py-2 border-bottom">
                                <span class="text-muted">Indicative Fee</span>
                                <strong class="text-primary">{{ $clinicSettings['currency_symbol'] ?? '₹' }}{{ number_format((float) $service->price, 0) }}</strong>
                            </div>
                        @endif
                    </div>
                    <a href="{{ route('appointments.create', ['service_id' => $service->id]) }}" class="btn mc-btn-primary w-100 py-2 mb-2">
                        <i class="bi bi-calendar2-check me-2"></i>Request Appointment
                    </a>
                    <a href="{{ route('contact.index') }}" class="btn btn-outline-primary w-100 rounded-3">
                        Ask a Question
                    </a>
                </div>
            </div>
        </div>

        @if($relatedServices->isNotEmpty())
            <h4 class="mb-4">More Medical Services</h4>
            <div class="row g-4">
                @foreach($relatedServices as $related)
                    <div class="col-md-4">
                        <x-service-card :service="$related" />
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
