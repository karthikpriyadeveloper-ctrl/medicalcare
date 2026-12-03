@extends('layouts.admin')

@section('title', 'Doctor Management - Admin Panel')
@section('page-title', 'Doctor Management')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <form method="GET" class="d-flex flex-wrap gap-2">
        <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search name, qualification..." style="min-width: 220px;">
        <select name="department_id" class="form-select form-select-sm" style="width: auto;">
            <option value="">All Departments</option>
            @foreach($departments as $dept)
                <option value="{{ $dept->id }}" @selected((string) request('department_id') === (string) $dept->id)>{{ $dept->name }}</option>
            @endforeach
        </select>
        <button class="btn btn-sm btn-outline-primary rounded-3" type="submit">Filter</button>
    </form>
    <a href="{{ route('admin.doctors.create') }}" class="btn mc-btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Add Doctor
    </a>
</div>

<div class="mc-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Order</th>
                    <th>Doctor</th>
                    <th>Department &amp; Specialization</th>
                    <th>Experience</th>
                    <th>Availability &amp; Consultation</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($doctors as $doctor)
                    <tr>
                        <td class="fw-semibold text-muted">{{ $doctor->sort_order }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img src="{{ $doctor->image_url }}" alt="{{ $doctor->name }}" class="rounded-circle border" style="width: 44px; height: 44px; object-fit: cover;">
                                <div>
                                    <div class="fw-bold">{{ $doctor->name }}</div>
                                    <div class="text-muted">{{ $doctor->qualification }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $doctor->specialization }}</div>
                            @if($doctor->department)
                                <span class="badge bg-primary-subtle text-primary-emphasis">{{ $doctor->department->name }}</span>
                            @endif
                        </td>
                        <td>{{ $doctor->experience_years }} yrs</td>
                        <td>
                            <div>{{ $doctor->available_time }}</div>
                            <div class="text-muted">
                                @if($doctor->consultation_info)
                                    {{ $doctor->consultation_info }}
                                @elseif((float) $doctor->consultation_fee > 0)
                                    Fee: {{ $clinicSettings['currency_symbol'] ?? '₹' }}{{ number_format((float) $doctor->consultation_fee, 0) }}
                                @else
                                    By Appointment
                                @endif
                            </div>
                        </td>
                        <td>
                            <form action="{{ route('admin.doctors.toggle', $doctor) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="badge border-0 rounded-pill px-3 py-2 {{ $doctor->is_active ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}">
                                    {{ $doctor->is_active ? 'Active' : 'Hidden' }}
                                </button>
                            </form>
                            @if($doctor->is_featured)
                                <span class="badge bg-info-subtle text-info-emphasis rounded-pill ms-1">Featured</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.doctors.edit', $doctor) }}" class="btn btn-sm btn-outline-primary rounded-3">Edit</a>
                            <form action="{{ route('admin.doctors.destroy', $doctor) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this doctor?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-3">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">No doctors added yet. Click "Add Doctor" to create your first profile.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $doctors->links() }}</div>
@endsection
