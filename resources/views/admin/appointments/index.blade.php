@extends('layouts.admin')

@section('title', 'Appointment Requests - Admin Panel')
@section('page-title', 'Appointment Requests')

@section('content')
<div class="mc-card p-3 mb-4">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Ref, patient name, phone, email">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All Statuses</option>
                @foreach(\App\Enums\AppointmentStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Preferred Date</label>
            <input type="date" name="date" value="{{ request('date') }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-primary flex-grow-1 rounded-3">Filter</button>
            <a href="{{ route('admin.appointments.index') }}" class="btn btn-sm btn-outline-secondary rounded-3">Reset</a>
        </div>
    </form>
</div>

<div class="mc-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Reference</th>
                    <th>Patient Details</th>
                    <th>Doctor &amp; Message</th>
                    <th>Preferred Date &amp; Time</th>
                    <th>Update Status &amp; Notes</th>
                    <th class="text-end">Delete</th>
                </tr>
            </thead>
            <tbody>
                @forelse($appointments as $appointment)
                    <tr>
                        <td class="fw-bold text-primary text-nowrap">
                            {{ $appointment->appointment_number }}
                            <div class="mt-1">
                                <span class="badge {{ $appointment->status->badgeClass() }} rounded-pill">{{ $appointment->status->label() }}</span>
                            </div>
                        </td>
                        <td>
                            <div class="fw-bold">{{ $appointment->patient_name }}</div>
                            <div class="text-muted"><i class="bi bi-telephone me-1"></i>{{ $appointment->patient_phone }}</div>
                            <div class="text-muted"><i class="bi bi-envelope me-1"></i>{{ $appointment->patient_email }}</div>
                        </td>
                        <td style="max-width: 260px;">
                            <div class="fw-semibold">{{ $appointment->doctor?->name ?? 'General Clinic' }}</div>
                            <div class="text-muted">{{ $appointment->specialization }}</div>
                            @if($appointment->symptoms)
                                <div class="mt-1 text-secondary fst-italic">"{{ Str::limit($appointment->symptoms, 120) }}"</div>
                            @endif
                        </td>
                        <td class="text-nowrap">
                            <div class="fw-semibold">{{ $appointment->appointment_date?->format('d M Y') }}</div>
                            <div class="text-muted">{{ $appointment->display_time }}</div>
                        </td>
                        <td style="min-width: 230px;">
                            <form action="{{ route('admin.appointments.status', $appointment) }}" method="POST" class="d-grid gap-1">
                                @csrf
                                @method('PATCH')
                                <div class="d-flex gap-1">
                                    <select name="status" class="form-select form-select-sm">
                                        @foreach(\App\Enums\AppointmentStatus::cases() as $status)
                                            <option value="{{ $status->value }}" @selected($appointment->status === $status)>{{ $status->label() }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary rounded-3">Save</button>
                                </div>
                                <input type="text" name="notes" value="{{ $appointment->notes }}" class="form-control form-control-sm" placeholder="Admin note (optional)">
                            </form>
                        </td>
                        <td class="text-end">
                            <form action="{{ route('admin.appointments.destroy', $appointment) }}" method="POST" onsubmit="return confirm('Delete this appointment request?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-3"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">No appointment requests found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $appointments->links() }}</div>
@endsection
