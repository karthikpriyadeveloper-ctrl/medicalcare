@php
    $layout = auth()->user()->isAdmin() || auth()->user()->isSuperAdmin() ? 'layouts.admin' : 'layouts.panel';
@endphp
@extends($layout)

@section('title', 'Patient Master Records - Medicare Clinic')
@section('page-title', 'Patient Master Directory (EMR)')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h5 class="mb-0 fw-bold">Registered Clinic Patients</h5>
        <p class="text-muted small mb-0">Search patients by MRN code, name, phone, or email to open longitudinal vitals and medical charts.</p>
    </div>
    @can('patients.create')
        <a href="{{ route('clinic.patients.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-person-plus-fill me-1"></i> Register New Patient
        </a>
    @endcan
</div>

<div class="mc-card p-3 p-md-4 mb-4">
    <form method="GET" action="{{ route('clinic.patients.index') }}" class="row g-2 align-items-end">
        <div class="col-md-6">
            <label class="form-label small fw-semibold mb-1">Search Patient</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="MRN code, name, phone, email...">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Blood Group</label>
            <select name="blood_group" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach(['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bg)
                    <option value="{{ $bg }}" @selected(request('blood_group') === $bg)>{{ $bg }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-search me-1"></i>Search</button>
            <a href="{{ route('clinic.patients.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="mc-card overflow-hidden">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>MRN Code</th>
                    <th>Patient</th>
                    <th>Demographics</th>
                    <th>Allergies / Chronic</th>
                    <th>Records</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($patients as $patient)
                    <tr>
                        <td class="fw-bold small text-primary text-nowrap">{{ $patient->patient_code }}</td>
                        <td>
                            <div class="fw-semibold">{{ $patient->name }}</div>
                            <div class="small text-muted">{{ $patient->phone }} {{ $patient->email ? '· '.$patient->email : '' }}</div>
                        </td>
                        <td class="small">
                            {{ $patient->gender ?? '—' }}{{ $patient->age ? ', '.$patient->age.'y' : '' }}
                            @if($patient->blood_group)
                                <span class="badge bg-danger-subtle text-danger-emphasis ms-1">{{ $patient->blood_group }}</span>
                            @endif
                        </td>
                        <td class="small">
                            @if($patient->allergies)
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Allergy</span>
                            @endif
                            @if($patient->chronic_conditions)
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">Chronic</span>
                            @endif
                            @if(! $patient->allergies && ! $patient->chronic_conditions)
                                <span class="text-muted">None noted</span>
                            @endif
                        </td>
                        <td class="small text-muted">
                            {{ $patient->visits_count }} visits · {{ $patient->vital_records_count }} vitals · {{ $patient->medical_records_count }} notes
                        </td>
                        <td class="text-end">
                            <a href="{{ route('clinic.patients.show', $patient) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-folder2-open me-1"></i> Open Chart
                            </a>
                            @can('patients.update')
                                <a href="{{ route('clinic.patients.edit', $patient) }}" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-pencil"></i>
                                </a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">No patients registered yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($patients->hasPages())
        <div class="p-3 border-top">{{ $patients->links() }}</div>
    @endif
</div>
@endsection
