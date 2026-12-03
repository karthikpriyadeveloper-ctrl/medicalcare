@extends('layouts.admin')

@section('title', 'Facilities Management - Admin Panel')
@section('page-title', 'Facilities Management')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <form method="GET" class="d-flex gap-2">
        <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search facilities..." style="min-width: 220px;">
        <button class="btn btn-sm btn-outline-primary rounded-3" type="submit">Search</button>
    </form>
    <a href="{{ route('admin.facilities.create') }}" class="btn mc-btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Add Facility
    </a>
</div>

<div class="mc-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Order</th>
                    <th>Facility</th>
                    <th>Category</th>
                    <th>Availability</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($facilities as $facility)
                    <tr>
                        <td class="fw-semibold text-muted">{{ $facility->sort_order }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img src="{{ $facility->image_url }}" alt="{{ $facility->title }}" class="rounded-3 border" style="width: 48px; height: 38px; object-fit: cover;">
                                <div>
                                    <div class="fw-bold">{{ $facility->title }}</div>
                                    <div class="text-muted text-truncate" style="max-width: 320px;">{{ $facility->short_description }}</div>
                                </div>
                            </div>
                        </td>
                        <td>{{ $facility->category ?: 'General' }}</td>
                        <td>{{ $facility->availability_info ?: 'Clinic Hours' }}</td>
                        <td>
                            <form action="{{ route('admin.facilities.toggle', $facility) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="badge border-0 rounded-pill px-3 py-2 {{ $facility->is_active ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}">
                                    {{ $facility->is_active ? 'Active' : 'Hidden' }}
                                </button>
                            </form>
                            @if($facility->is_featured)
                                <span class="badge bg-info-subtle text-info-emphasis rounded-pill ms-1">Featured</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.facilities.edit', $facility) }}" class="btn btn-sm btn-outline-primary rounded-3">Edit</a>
                            <form action="{{ route('admin.facilities.destroy', $facility) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this facility?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-3">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">No facilities added yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $facilities->links() }}</div>
@endsection
