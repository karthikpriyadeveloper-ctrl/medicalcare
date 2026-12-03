@extends('layouts.app')

@section('title', $doctor->name . ' - ' . $doctor->specialization . ' | ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic'))
@section('meta_description', Str::limit($doctor->description ?: "{$doctor->name} ({$doctor->qualification}) - {$doctor->specialization} specialist with {$doctor->experience_years} years of experience.", 160))

@section('content')
<x-page-header
    :title="$doctor->name"
    :subtitle="$doctor->qualification . ' · ' . $doctor->specialization"
    :breadcrumbs="['Doctors' => route('doctors.index'), $doctor->name => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        <div class="row g-4 mb-5">
            <div class="col-lg-4">
                <div class="mc-card overflow-hidden">
                    <img src="{{ $doctor->image_url }}"
                         alt="{{ $doctor->name }}"
                         onerror="this.onerror=null;this.src='{{ asset('images/doctor-placeholder.svg') }}';"
                         style="width: 100%; height: 340px; object-fit: cover;">
                    <div class="p-4">
                        @if($doctor->department)
                            <a href="{{ route('departments.show', $doctor->department->slug) }}" class="badge bg-primary-subtle text-primary-emphasis text-decoration-none rounded-pill px-3 py-2 mb-3">
                                {{ $doctor->department->name }}
                            </a>
                        @endif
                        <div class="d-grid gap-2 small mb-4">
                            <div class="d-flex justify-content-between py-2 border-bottom">
                                <span class="text-muted">Experience</span>
                                <strong>{{ $doctor->experience_years }} Years</strong>
                            </div>
                            <div class="d-flex justify-content-between py-2 border-bottom">
                                <span class="text-muted">Availability</span>
                                <strong class="text-end">{{ $doctor->available_time }}</strong>
                            </div>
                            @if((float) $doctor->consultation_fee > 0)
                                <div class="d-flex justify-content-between py-2 border-bottom">
                                    <span class="text-muted">Consultation Fee</span>
                                    <strong class="text-primary">{{ $clinicSettings['currency_symbol'] ?? '₹' }}{{ number_format((float) $doctor->consultation_fee, 0) }}</strong>
                                </div>
                            @endif
                            @if($doctor->consultation_info)
                                <div class="py-2 border-bottom">
                                    <div class="text-muted mb-1">Consultation Info</div>
                                    <strong>{{ $doctor->consultation_info }}</strong>
                                </div>
                            @endif
                        </div>

                        <a href="{{ route('appointments.create', ['doctor_id' => $doctor->id]) }}" class="btn mc-btn-primary w-100 py-2">
                            <i class="bi bi-calendar2-check me-2"></i>Request Appointment
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="mc-card p-4 p-md-5 h-100">
                    <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill px-3 py-1 mb-2">{{ $doctor->specialization }}</span>
                    <h2 class="mb-1">{{ $doctor->name }}</h2>
                    <p class="text-muted fw-semibold mb-4">{{ $doctor->qualification }}</p>

                    <h5 class="mb-2">About the Doctor</h5>
                    <p class="text-secondary mb-4">
                        {!! nl2br(e($doctor->description ?: 'Dedicated specialist offering thorough clinical consultations and patient-first care.')) !!}
                    </p>

                    @if(! empty($doctor->available_days))
                        <h6 class="fw-bold mb-2">Consultation Days</h6>
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            @foreach($doctor->available_days as $day)
                                <span class="badge bg-light text-dark border rounded-pill px-3 py-2">{{ $day }}</span>
                            @endforeach
                        </div>
                    @endif

                    @if($doctor->phone || $doctor->email)
                        <div class="p-3 rounded-3 bg-light-subtle border small">
                            <div class="fw-bold mb-1">Clinic Desk Contact</div>
                            @if($doctor->phone)
                                <div><i class="bi bi-telephone text-primary me-2"></i>{{ $doctor->phone }}</div>
                            @endif
                            @if($doctor->email)
                                <div><i class="bi bi-envelope text-primary me-2"></i>{{ $doctor->email }}</div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @if($relatedDoctors->isNotEmpty())
            <h4 class="mb-4">Other Specialists You May Consider</h4>
            <div class="row g-4">
                @foreach($relatedDoctors as $related)
                    <div class="col-md-4">
                        <x-doctor-card :doctor="$related" />
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
