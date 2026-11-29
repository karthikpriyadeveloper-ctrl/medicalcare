@extends('layouts.panel')

@section('title', 'Receptionist Desk - Medicare Clinic')
@section('page-title', 'Front Desk & Reception Console')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Today's Appointments" :value="$stats['today_appointments']" icon="bi-calendar2-check" color="primary" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Pending Check-Ins" :value="$stats['pending_checkins']" icon="bi-hourglass-split" color="warning" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Today's Queue Tokens" :value="$stats['today_tokens']" icon="bi-ticket-perforated" color="info" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Registered Patients" :value="$stats['total_patients']" icon="bi-people" color="success" />
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="mc-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0"><i class="bi bi-person-plus text-primary me-2"></i>Quick Walk-In Token</h5>
                <a href="{{ route('clinic.patients.create') }}" class="btn btn-sm btn-outline-primary">Full Registration</a>
            </div>
            @if($doctors->isEmpty())
                <div class="alert alert-warning small d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <span><i class="bi bi-exclamation-triangle me-2"></i>No active doctors configured yet. Add a Doctor before issuing walk-in tokens.</span>
                    @if(auth()->user()?->isAdmin() || auth()->user()?->isSuperAdmin())
                        <a href="{{ route('admin.doctors.create') }}" class="btn btn-sm btn-warning">Add Doctor</a>
                    @endif
                </div>
            @endif
            <form method="POST" action="{{ route('reception.walkin') }}" class="row g-2">
                @csrf
                <div class="col-md-6">
                    <label class="form-label small fw-semibold mb-1">Patient Name *</label>
                    <input type="text" name="patient_name" value="{{ old('patient_name') }}" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold mb-1">Phone *</label>
                    <input type="text" name="patient_phone" value="{{ old('patient_phone') }}" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Age</label>
                    <input type="number" name="patient_age" min="0" max="120" value="{{ old('patient_age') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Gender</label>
                    <select name="patient_gender" class="form-select form-select-sm">
                        <option value="">Select</option>
                        <option value="Male" @selected(old('patient_gender') === 'Male')>Male</option>
                        <option value="Female" @selected(old('patient_gender') === 'Female')>Female</option>
                        <option value="Other" @selected(old('patient_gender') === 'Other')>Other</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Doctor *</label>
                    <select name="doctor_id" class="form-select form-select-sm" required>
                        <option value="">-- Select Doctor --</option>
                        @foreach($doctors as $doc)
                            <option value="{{ $doc->id }}" @selected((string) old('doctor_id', $doctors->first()?->id) === (string) $doc->id)>{{ $doc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold mb-1">Reason / Complaint</label>
                    <input type="text" name="chief_complaint" value="{{ old('chief_complaint') }}" class="form-control form-control-sm" placeholder="Fever, routine checkup...">
                </div>
                <div class="col-12 mt-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100" @disabled($doctors->isEmpty())><i class="bi bi-ticket-detailed me-1"></i> Issue Token &amp; Send to Queue</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="mc-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0"><i class="bi bi-calendar2-week text-success me-2"></i>Today's Appointments ({{ $selectedDate }})</h5>
                <a href="{{ route('clinic.patients.index') }}" class="btn btn-sm btn-outline-secondary">All Patients</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Time</th>
                            <th>Patient</th>
                            <th>Doctor</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($todayAppointments as $apt)
                            <tr class="small">
                                <td class="fw-semibold">{{ \Carbon\Carbon::parse($apt->appointment_time)->format('h:i A') }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $apt->patient_name }}</div>
                                    <div class="text-muted">{{ $apt->patient_phone }}</div>
                                </td>
                                <td>{{ $apt->doctor?->name }}</td>
                                <td><span class="badge {{ $apt->status->badgeClass() }}">{{ $apt->status->label() }}</span></td>
                                <td class="text-end">
                                    @if($apt->visit)
                                        <span class="badge bg-success-subtle text-success-emphasis">Token #{{ $apt->visit->token_number }}</span>
                                    @else
                                        <form method="POST" action="{{ route('reception.checkin', $apt) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-primary py-0 px-2">Check In</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No appointments scheduled for {{ $selectedDate }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
