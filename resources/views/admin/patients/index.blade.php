@extends('layouts.admin')

@section('title', 'Manage Patients - Medicare Admin')
@section('page-title', 'Manage Patients')

@section('content')
<div class="mc-card p-4">
    <form action="{{ route('admin.patients.index') }}" method="GET" class="row g-2 mb-4" style="max-width: 420px;">
        <div class="col">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search name, email, or phone...">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-outline-primary btn-sm">Search</button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light">
                <tr>
                    <th>Patient</th>
                    <th>Phone</th>
                    <th>Blood Group</th>
                    <th>Appointments</th>
                    <th>Orders</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($patients as $patient)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $patient->name }}</div>
                            <div class="small text-muted">{{ $patient->email }}</div>
                        </td>
                        <td>{{ $patient->phone ?? '-' }}</td>
                        <td>{{ $patient->blood_group ?? '-' }}</td>
                        <td>{{ $patient->appointments_count }}</td>
                        <td>{{ $patient->orders_count }}</td>
                        <td>
                            <span class="badge {{ $patient->is_active ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis' }}">
                                {{ $patient->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('admin.patients.show', $patient) }}" class="btn btn-sm btn-outline-primary">Details</a>
                                <form action="{{ route('admin.patients.toggle', $patient) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm {{ $patient->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}">
                                        {{ $patient->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No patients found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $patients->links() }}</div>
</div>
@endsection
