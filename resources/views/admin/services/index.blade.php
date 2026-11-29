@extends('layouts.admin')

@section('title', 'Manage Services - Medicare Admin')
@section('page-title', 'Manage Medical Services')

@section('content')
<div class="mc-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <form action="{{ route('admin.services.index') }}" method="GET" class="d-flex gap-2">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search services...">
            <button type="submit" class="btn btn-outline-primary btn-sm">Search</button>
        </form>
        <a href="{{ route('admin.services.create') }}" class="btn mc-btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Add Service
        </a>
    </div>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light">
                <tr>
                    <th>Service</th>
                    <th>Department</th>
                    <th>Price</th>
                    <th>Duration</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($services as $service)
                    <tr>
                        <td>
                            <div class="fw-bold"><i class="bi {{ $service->icon ?: 'bi-heart-pulse' }} text-primary me-2"></i>{{ $service->title }}</div>
                            <div class="small text-muted">{{ Str::limit($service->short_description, 60) }}</div>
                        </td>
                        <td>{{ $service->department ?? '-' }}</td>
                        <td>{{ $service->price !== null ? '₹' . number_format((float) $service->price, 2) : '-' }}</td>
                        <td>{{ $service->duration ?? '-' }}</td>
                        <td>
                            <span class="badge {{ $service->is_active ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}">
                                {{ $service->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('admin.services.edit', $service) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                <form action="{{ route('admin.services.destroy', $service) }}" method="POST" onsubmit="return confirm('Delete this service?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No services found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $services->links() }}</div>
</div>
@endsection
