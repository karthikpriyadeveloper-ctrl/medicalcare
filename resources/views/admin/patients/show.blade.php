@extends('layouts.admin')

@section('title', $patient->name . ' - Patient Profile')
@section('page-title', 'Patient Record: ' . $patient->name)

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="mc-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Patient Information</h5>
                <span class="badge {{ $patient->is_active ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis' }}">
                    {{ $patient->is_active ? 'Active' : 'Inactive' }}
                </span>
            </div>
            <div class="small d-grid gap-2">
                <div><strong>Name:</strong> {{ $patient->name }}</div>
                <div><strong>Email:</strong> {{ $patient->email }}</div>
                <div><strong>Phone:</strong> {{ $patient->phone ?? '-' }}</div>
                <div><strong>DOB:</strong> {{ $patient->date_of_birth?->format('d M Y') ?? '-' }}</div>
                <div><strong>Gender:</strong> {{ $patient->gender ?? '-' }}</div>
                <div><strong>Blood Group:</strong> {{ $patient->blood_group ?? '-' }}</div>
                <div><strong>Emergency Contact:</strong> {{ $patient->emergency_contact ?? '-' }}</div>
            </div>
            <div class="d-flex gap-2 mt-4">
                <form action="{{ route('admin.patients.toggle', $patient) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-sm {{ $patient->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}">
                        {{ $patient->is_active ? 'Deactivate Account' : 'Activate Account' }}
                    </button>
                </form>
                <a href="{{ route('admin.patients.index') }}" class="btn btn-outline-secondary btn-sm">Back to Patients</a>
            </div>
        </div>

        <div class="mc-card p-4">
            <h5 class="mb-3">Saved Addresses ({{ $patient->addresses->count() }})</h5>
            @forelse($patient->addresses as $address)
                <div class="border rounded-3 p-2 mb-2 small {{ $address->is_default ? 'border-primary bg-light' : '' }}">
                    <div class="fw-bold">
                        {{ $address->label }}
                        @if($address->is_default)
                            <span class="badge bg-success ms-1">Default</span>
                        @endif
                    </div>
                    <div>{{ $address->full_name }} &bull; {{ $address->phone }}</div>
                    <div class="text-muted">{{ $address->formatted_address }}</div>
                </div>
            @empty
                <p class="text-muted small mb-0">No saved delivery addresses.</p>
            @endforelse
        </div>
    </div>

    <div class="col-lg-8">
        <div class="mc-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0"><i class="bi bi-capsule text-primary me-2"></i>Clinic Visits &amp; Ordered Tablets ({{ $clinicVisits->count() }})</h5>
                <a href="{{ route('admin.queue.index') }}" class="btn btn-sm btn-outline-primary">Today's Queue</a>
            </div>
            @forelse($clinicVisits as $visit)
                <div class="border rounded-3 p-3 mb-3 bg-light">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                        <div>
                            <span class="badge bg-primary me-1">{{ $visit->visit_date->format('d M Y') }}</span>
                            <strong>{{ $visit->service?->title ?? 'General Consultation' }}</strong>
                            <span class="small text-muted">({{ $visit->visit_number }})</span>
                        </div>
                        <div class="d-flex gap-1">
                            <a href="{{ route('admin.visits.show', $visit) }}" class="btn btn-sm btn-outline-primary">Open Rx</a>
                            <a href="{{ route('admin.visits.print', $visit) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i></a>
                        </div>
                    </div>
                    @if($visit->diagnosis)
                        <div class="small mb-2"><strong>Diagnosis:</strong> {{ $visit->diagnosis }}</div>
                    @endif
                    @if($visit->prescriptions->isNotEmpty())
                        <ol class="small ps-3 mb-0">
                            @foreach($visit->prescriptions as $rx)
                                <li><strong>{{ $rx->medicine_name }}</strong> <span class="text-muted">({{ $rx->dosage }}, {{ $rx->timing }}, {{ $rx->duration }})</span></li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            @empty
                <p class="text-muted small mb-0">No clinic visits recorded yet.</p>
            @endforelse
        </div>

        <div class="mc-card p-4 mb-4">
            <h5 class="mb-3">Appointments ({{ $patient->appointments->count() }})</h5>
            @forelse($patient->appointments as $apt)
                <div class="border-bottom py-2 d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fw-bold">{{ $apt->doctor?->name }} ({{ $apt->specialization }})</div>
                        <div class="small text-muted">{{ $apt->appointment_number }} &bull; {{ $apt->appointment_date->format('d M Y') }} {{ \Carbon\Carbon::parse($apt->appointment_time)->format('h:i A') }}</div>
                    </div>
                    <span class="badge {{ $apt->status->badgeClass() }}">{{ $apt->status->label() }}</span>
                </div>
            @empty
                <p class="text-muted small mb-0">No appointments booked.</p>
            @endforelse
        </div>

        <div class="mc-card p-4">
            <h5 class="mb-3">Pharmacy Orders ({{ $patient->orders->count() }})</h5>
            @forelse($patient->orders as $order)
                <div class="border-bottom py-2 d-flex justify-content-between align-items-center">
                    <div>
                        <a href="{{ route('admin.orders.show', $order) }}" class="fw-bold text-decoration-none">{{ $order->order_number }}</a>
                        <div class="small text-muted">{{ $order->created_at->format('d M Y') }} &bull; ₹{{ number_format((float) $order->total_amount, 2) }}</div>
                    </div>
                    <span class="badge {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span>
                </div>
            @empty
                <p class="text-muted small mb-0">No orders placed.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
