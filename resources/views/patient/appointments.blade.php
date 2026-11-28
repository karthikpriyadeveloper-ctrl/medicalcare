@extends('layouts.dashboard')

@section('title', 'My Appointments - Medicare Clinic')

@section('dashboard-content')
<div class="mc-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h4 class="mb-0">My Appointments</h4>
        <div class="d-flex gap-2">
            <form method="GET" action="{{ route('patient.appointments') }}" class="d-flex gap-2">
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    @foreach(\App\Enums\AppointmentStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('appointments.create') }}" class="btn mc-btn-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i> New Booking
            </a>
        </div>
    </div>

    @if($appointments->isEmpty())
        <div class="text-center py-5">
            <i class="bi bi-calendar2-x fs-1 text-muted mb-2 d-block"></i>
            <p class="text-muted mb-3">No appointments found.</p>
            <a href="{{ route('appointments.create') }}" class="btn mc-btn-primary btn-sm">Book an Appointment</a>
        </div>
    @else
        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Ref #</th>
                        <th>Doctor</th>
                        <th>Date & Time</th>
                        <th>Symptoms</th>
                        <th>Fee</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($appointments as $appointment)
                        <tr>
                            <td class="fw-semibold small">{{ $appointment->appointment_number }}</td>
                            <td>
                                <div class="fw-bold">{{ $appointment->doctor?->name }}</div>
                                <div class="small text-muted">{{ $appointment->specialization }}</div>
                            </td>
                            <td>
                                <div>{{ $appointment->appointment_date->format('d M Y') }}</div>
                                <div class="small text-muted">{{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</div>
                            </td>
                            <td class="small text-muted" style="max-width: 220px;">
                                <div>{{ Str::limit($appointment->symptoms, 60) }}</div>
                                @if($appointment->notes)
                                    <div class="text-primary mt-1"><i class="bi bi-chat-left-text me-1"></i>{{ $appointment->notes }}</div>
                                @endif
                            </td>
                            <td>₹{{ number_format((float) $appointment->consultation_fee, 0) }}</td>
                            <td><span class="badge {{ $appointment->status->badgeClass() }}">{{ $appointment->status->label() }}</span></td>
                            <td class="text-end">
                                @can('cancel', $appointment)
                                    <form action="{{ route('patient.appointments.cancel', $appointment) }}" method="POST" onsubmit="return confirm('Cancel this appointment?');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Cancel</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $appointments->links() }}</div>
    @endif
</div>
@endsection
