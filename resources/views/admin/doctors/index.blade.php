@extends('layouts.admin')

@section('title', 'Manage Doctors - Medicare Admin')
@section('page-title', 'Manage Doctors')

@section('content')
<div class="mc-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <form action="{{ route('admin.doctors.index') }}" method="GET" class="d-flex gap-2">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search doctors...">
            <button type="submit" class="btn btn-outline-primary btn-sm">Search</button>
        </form>
        <a href="{{ route('admin.doctors.create') }}" class="btn mc-btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Add Doctor
        </a>
    </div>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light">
                <tr>
                    <th>Doctor</th>
                    <th>Specialization</th>
                    <th>Experience</th>
                    <th>Fee</th>
                    <th>Availability</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($doctors as $doctor)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <img src="{{ $doctor->image_url }}" alt="{{ $doctor->name }}" style="width: 44px; height: 44px; object-fit: cover;" class="rounded-circle border">
                                <div>
                                    <div class="fw-bold">{{ $doctor->name }}</div>
                                    <div class="small text-muted">{{ $doctor->qualification }}</div>
                                </div>
                            </div>
                        </td>
                        <td>{{ $doctor->specialization }}</td>
                        <td>{{ $doctor->experience_years }} yrs</td>
                        <td class="fw-semibold">₹{{ number_format((float) $doctor->consultation_fee, 2) }}</td>
                        <td class="small">{{ $doctor->available_time }}</td>
                        <td>
                            <span class="badge {{ $doctor->is_active ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}">
                                {{ $doctor->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('admin.doctors.edit', $doctor) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                <form action="{{ route('admin.doctors.destroy', $doctor) }}" method="POST" onsubmit="return confirm('Delete this doctor?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No doctors found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $doctors->links() }}</div>
</div>
@endsection
