@extends('layouts.app')

@section('title', $doctor->name . ' - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic'))

@section('content')
<x-page-header
    :title="$doctor->name"
    :subtitle="$doctor->qualification . ' • ' . $doctor->specialization"
    :breadcrumbs="['Doctors' => route('doctors.index'), $doctor->name => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="mc-card overflow-hidden">
                    <img src="{{ $doctor->image_url }}"
                         alt="{{ $doctor->name }}"
                         onerror="this.onerror=null;this.src='{{ asset('images/doctor-placeholder.svg') }}';"
                         class="w-100"
                         style="height: 320px; object-fit: cover;">
                    <div class="p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="badge bg-primary-subtle text-primary-emphasis px-3 py-2">{{ $doctor->specialization }}</span>
                            <span class="fs-5 fw-bold text-success">₹{{ number_format((float) $doctor->consultation_fee, 2) }}</span>
                        </div>
                        <ul class="list-unstyled small d-grid gap-2 text-secondary mb-4">
                            <li><i class="bi bi-mortarboard text-primary me-2"></i><strong>Qualification:</strong> {{ $doctor->qualification }}</li>
                            <li><i class="bi bi-award text-primary me-2"></i><strong>Experience:</strong> {{ $doctor->experience_years }} Years</li>
                            <li><i class="bi bi-clock text-primary me-2"></i><strong>Timings:</strong> {{ $doctor->available_time }}</li>
                            @if($doctor->phone)
                                <li><i class="bi bi-telephone text-primary me-2"></i><strong>Phone:</strong> {{ $doctor->phone }}</li>
                            @endif
                            @if($doctor->email)
                                <li><i class="bi bi-envelope text-primary me-2"></i><strong>Email:</strong> {{ $doctor->email }}</li>
                            @endif
                        </ul>
                        <a href="{{ route('appointments.create', ['doctor_id' => $doctor->id]) }}" class="btn mc-btn-primary w-100">
                            <i class="bi bi-calendar2-check me-2"></i>Book Appointment
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="mc-card p-4 p-md-5 mb-4">
                    <h4 class="mb-3">About {{ $doctor->name }}</h4>
                    <p class="text-secondary mb-4" style="white-space: pre-line;">{{ $doctor->description ?: 'Experienced specialist committed to evidence-based patient care.' }}</p>

                    <h5 class="mb-3">Available Days & Consultation Schedule</h5>
                    <div class="d-flex flex-wrap gap-2 mb-4">
                        @foreach(($doctor->available_days ?? []) as $day)
                            <span class="badge bg-light text-dark border px-3 py-2"><i class="bi bi-calendar-day text-primary me-1"></i>{{ $day }}</span>
                        @endforeach
                    </div>

                    @if($doctor->schedules->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Day</th>
                                        <th>Consultation Window</th>
                                        <th>Slot Duration</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($doctor->schedules as $schedule)
                                        <tr>
                                            <td class="fw-semibold">{{ $schedule->day_of_week }}</td>
                                            <td>{{ \Carbon\Carbon::parse($schedule->start_time)->format('h:i A') }} - {{ \Carbon\Carbon::parse($schedule->end_time)->format('h:i A') }}</td>
                                            <td>{{ $schedule->slot_duration_minutes }} mins</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                @if($relatedDoctors->isNotEmpty())
                    <h5 class="mb-3">Other {{ $doctor->specialization }} Specialists</h5>
                    <div class="row g-3">
                        @foreach($relatedDoctors as $related)
                            <div class="col-md-6">
                                <x-doctor-card :doctor="$related" />
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
