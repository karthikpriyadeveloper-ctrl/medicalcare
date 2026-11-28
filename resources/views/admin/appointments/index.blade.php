@extends('layouts.admin')

@section('title', 'Manage Appointments - Medicare Admin')
@section('page-title', 'Manage Appointments')

@section('content')
<div class="mc-card p-4">
    <form action="{{ route('admin.appointments.index') }}" method="GET" class="row g-2 mb-4">
        <div class="col-md-4">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search ref #, patient name or email...">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Statuses</option>
                @foreach(\App\Enums\AppointmentStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <input type="date" name="date" value="{{ request('date') }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-outline-primary btn-sm flex-grow-1">Filter</button>
            <a href="{{ route('admin.appointments.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light">
                <tr>
                    <th>Ref #</th>
                    <th>Patient</th>
                    <th>Doctor</th>
                    <th>Date & Slot</th>
                    <th>Symptoms</th>
                    <th>Status Update</th>
                    <th class="text-end">Delete</th>
                </tr>
            </thead>
            <tbody>
                @forelse($appointments as $apt)
                    <tr>
                        <td class="fw-bold small">{{ $apt->appointment_number }}</td>
                        <td>
                            <div class="fw-semibold">{{ $apt->patient_name }}</div>
                            <div class="small text-muted">{{ $apt->patient_phone }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $apt->doctor?->name }}</div>
                            <div class="small text-muted">{{ $apt->specialization }}</div>
                        </td>
                        <td class="small">
                            <div>{{ $apt->appointment_date->format('d M Y') }}</div>
                            <div class="text-primary fw-semibold">{{ \Carbon\Carbon::parse($apt->appointment_time)->format('h:i A') }}</div>
                        </td>
                        <td class="small text-muted" style="max-width: 220px;" title="{{ $apt->symptoms }}">
                            {{ Str::limit($apt->symptoms, 80) }}
                        </td>
                        <td>
                            <form action="{{ route('admin.appointments.status', $apt) }}" method="POST" class="d-flex flex-column gap-1">
                                @csrf
                                @method('PATCH')
                                <div class="d-flex gap-1">
                                    <select name="status" class="form-select form-select-sm" style="width: 130px;">
                                        @foreach(\App\Enums\AppointmentStatus::cases() as $st)
                                            <option value="{{ $st->value }}" @selected($apt->status === $st)>{{ $st->label() }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary">Save</button>
                                </div>
                                <input type="text" name="notes" value="{{ $apt->notes }}" class="form-control form-control-sm" placeholder="Doctor / clinic note...">
                            </form>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                @if(in_array($apt->status, [\App\Enums\AppointmentStatus::Pending, \App\Enums\AppointmentStatus::Confirmed], true))
                                    <form action="{{ route('admin.queue.checkin', $apt) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-success" title="Check-In to Queue & Rx Pad">
                                            <i class="bi bi-clipboard2-pulse"></i>
                                        </button>
                                    </form>
                                @endif
                                <form action="{{ route('admin.appointments.destroy', $apt) }}" method="POST" onsubmit="return confirm('Delete this appointment?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No appointments found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $appointments->links() }}</div>
</div>
@endsection
