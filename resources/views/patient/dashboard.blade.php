@extends('layouts.dashboard')

@section('title', 'Patient Dashboard - Medicare Clinic')

@section('dashboard-content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="mb-1">Welcome, {{ auth()->user()->name }}</h3>
        <p class="text-muted small mb-0">Manage your upcoming clinic consultations, pharmacy orders, and saved delivery addresses.</p>
    </div>
    <a href="{{ route('appointments.create') }}" class="btn mc-btn-primary btn-sm">
        <i class="bi bi-calendar2-plus me-1"></i> Book Appointment
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <x-stat-card title="Clinic Visits & Rx" :value="$stats['clinic_visits']" icon="bi-file-earmark-medical" color="primary" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card title="Upcoming Visits" :value="$stats['upcoming_appointments']" icon="bi-clock-history" color="info" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card title="Pharmacy Orders" :value="$stats['total_orders']" icon="bi-bag-check" color="success" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card title="Saved Addresses" :value="$stats['saved_addresses']" icon="bi-geo-alt" color="warning" />
    </div>
</div>

@if($recentVisits->isNotEmpty())
    <div class="mc-card p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0"><i class="bi bi-capsule text-primary me-2"></i>Recent Clinic Visits &amp; Prescribed Tablets</h5>
            <a href="{{ route('patient.history') }}" class="small text-decoration-none fw-semibold">Full Medical History</a>
        </div>
        <div class="d-grid gap-3">
            @foreach($recentVisits->take(2) as $visit)
                <div class="border rounded-3 p-3 bg-light">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div>
                            <span class="badge bg-primary me-1">{{ $visit->visit_date->format('d M Y') }}</span>
                            <strong>{{ $visit->service?->title ?? 'General Consultation' }}</strong>
                            @if($visit->diagnosis)
                                <span class="small text-muted ms-1">&bull; {{ $visit->diagnosis }}</span>
                            @endif
                        </div>
                        <a href="{{ route('patient.history.print', $visit) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-printer me-1"></i> Print Rx
                        </a>
                    </div>
                    @if($visit->prescriptions->isNotEmpty())
                        <ol class="small mb-0 ps-3">
                            @foreach($visit->prescriptions as $rx)
                                <li>
                                    <strong>{{ $rx->medicine_name }}</strong>
                                    <span class="text-muted">({{ $rx->dosage }} &bull; {{ $rx->timing }} &bull; {{ $rx->duration }})</span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-6">
        <div class="mc-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Upcoming Appointments</h5>
                <a href="{{ route('patient.appointments') }}" class="small text-decoration-none">View All</a>
            </div>
            @if($upcomingAppointments->isEmpty())
                <p class="text-muted small mb-0">No upcoming appointments scheduled.</p>
            @else
                <div class="list-group list-group-flush">
                    @foreach($upcomingAppointments as $apt)
                        <div class="list-group-item px-0">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fw-bold">{{ $apt->doctor?->name }}</div>
                                    <div class="small text-muted">{{ $apt->specialization }} &bull; {{ $apt->appointment_date->format('d M Y') }} at {{ \Carbon\Carbon::parse($apt->appointment_time)->format('h:i A') }}</div>
                                </div>
                                <span class="badge {{ $apt->status->badgeClass() }}">{{ $apt->status->label() }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-6">
        <div class="mc-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Recent Pharmacy Orders</h5>
                <a href="{{ route('patient.orders') }}" class="small text-decoration-none">View All</a>
            </div>
            @if($recentOrders->isEmpty())
                <p class="text-muted small mb-0">You have not placed any medical store orders yet.</p>
            @else
                <div class="list-group list-group-flush">
                    @foreach($recentOrders as $order)
                        <a href="{{ route('patient.orders.show', $order) }}" class="list-group-item list-group-item-action px-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-bold">{{ $order->order_number }}</div>
                                    <div class="small text-muted">{{ $order->created_at->format('d M Y') }} &bull; ₹{{ number_format((float) $order->total_amount, 2) }}</div>
                                </div>
                                <span class="badge {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
