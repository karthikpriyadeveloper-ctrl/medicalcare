@extends('layouts.admin')

@section('title', 'Department Management - Admin Panel')
@section('page-title', 'Department Management')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="mc-card p-4">
            <h5 class="mb-3">Add Department</h5>
            <form action="{{ route('admin.departments.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Department Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" class="form-control" placeholder="e.g. Cardiology" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Code</label>
                        <input type="text" name="code" value="{{ old('code') }}" class="form-control" placeholder="Auto or CAR">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Display Order</label>
                        <input type="number" name="sort_order" min="0" value="{{ old('sort_order', 0) }}" class="form-control">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Bootstrap Icon Class</label>
                    <input type="text" name="icon" value="{{ old('icon', 'bi-hospital') }}" class="form-control" placeholder="bi-heart-pulse">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Department Image (Optional)</label>
                    <input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Description</label>
                    <textarea name="description" rows="3" class="form-control" placeholder="Overview of clinical care in this department...">{{ old('description') }}</textarea>
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="newDeptActive" checked>
                    <label class="form-check-label small fw-semibold" for="newDeptActive">Active on Public Website</label>
                </div>
                <button type="submit" class="btn mc-btn-primary w-100">
                    <i class="bi bi-plus-lg me-1"></i>Add Department
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="mc-card p-4">
            <h5 class="mb-3">All Departments</h5>
            <div class="d-grid gap-3">
                @forelse($departments as $department)
                    <div class="border rounded-3 p-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-primary-subtle text-primary-emphasis">{{ $department->code }}</span>
                                <h6 class="mb-0 fw-bold">{{ $department->name }}</h6>
                                <span class="small text-muted">Order: {{ $department->sort_order }} · {{ $department->doctors_count }} doctors</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <form action="{{ route('admin.departments.toggle', $department) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="badge border-0 rounded-pill px-3 py-1 {{ $department->is_active ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}">
                                        {{ $department->is_active ? 'Active' : 'Hidden' }}
                                    </button>
                                </form>
                                <form action="{{ route('admin.departments.destroy', $department) }}" method="POST" onsubmit="return confirm('Remove this department?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-3">Delete</button>
                                </form>
                            </div>
                        </div>

                        <form action="{{ route('admin.departments.update', $department) }}" method="POST" enctype="multipart/form-data" class="row g-2 align-items-end pt-2 border-top">
                            @csrf
                            @method('PUT')
                            <div class="col-md-4">
                                <label class="form-label small mb-1">Name</label>
                                <input type="text" name="name" value="{{ $department->name }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small mb-1">Code</label>
                                <input type="text" name="code" value="{{ $department->code }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small mb-1">Icon</label>
                                <input type="text" name="icon" value="{{ $department->icon ?? 'bi-hospital' }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small mb-1">Order</label>
                                <input type="number" name="sort_order" min="0" value="{{ $department->sort_order }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-7">
                                <label class="form-label small mb-1">Description</label>
                                <input type="text" name="description" value="{{ $department->description }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small mb-1">Replace Image</label>
                                <input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-2 d-flex flex-column gap-1">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="deptAct{{ $department->id }}" @checked($department->is_active)>
                                    <label class="form-check-label small" for="deptAct{{ $department->id }}">Active</label>
                                </div>
                                <button type="submit" class="btn btn-sm btn-primary rounded-3">Save</button>
                            </div>
                        </form>
                    </div>
                @empty
                    <p class="text-muted small mb-0">No departments created yet.</p>
                @endforelse
            </div>
            <div class="mt-3">{{ $departments->links() }}</div>
        </div>
    </div>
</div>
@endsection
