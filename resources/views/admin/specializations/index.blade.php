@extends('layouts.admin')

@section('title', 'Specialization Management - Admin Panel')
@section('page-title', 'Specialization Management')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="mc-card p-4">
            <h5 class="mb-3">Add Specialization</h5>
            <form action="{{ route('admin.specializations.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Specialization Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" class="form-control" placeholder="e.g. Preventive Cardiology" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Linked Department</label>
                    <select name="department_id" class="form-select">
                        <option value="">-- Optional Department --</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" @selected((string) old('department_id') === (string) $dept->id)>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Icon Class</label>
                        <input type="text" name="icon" value="{{ old('icon', 'bi-heart-pulse') }}" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Display Order</label>
                        <input type="number" name="sort_order" min="0" value="{{ old('sort_order', 0) }}" class="form-control">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Image (Optional)</label>
                    <input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Description</label>
                    <textarea name="description" rows="3" class="form-control">{{ old('description') }}</textarea>
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="newSpecAct" checked>
                    <label class="form-check-label small fw-semibold" for="newSpecAct">Active on Public Website</label>
                </div>
                <button type="submit" class="btn mc-btn-primary w-100">
                    <i class="bi bi-plus-lg me-1"></i>Add Specialization
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="mc-card p-4">
            <h5 class="mb-3">All Specializations</h5>
            <div class="d-grid gap-3">
                @forelse($specializations as $spec)
                    <div class="border rounded-3 p-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <div>
                                <strong class="me-2">{{ $spec->name }}</strong>
                                @if($spec->department)
                                    <span class="badge bg-primary-subtle text-primary-emphasis">{{ $spec->department->name }}</span>
                                @endif
                                <span class="small text-muted ms-1">Order: {{ $spec->sort_order }}</span>
                            </div>
                            <div class="d-flex gap-2">
                                <form action="{{ route('admin.specializations.toggle', $spec) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="badge border-0 rounded-pill px-3 py-1 {{ $spec->is_active ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}">
                                        {{ $spec->is_active ? 'Active' : 'Hidden' }}
                                    </button>
                                </form>
                                <form action="{{ route('admin.specializations.destroy', $spec) }}" method="POST" onsubmit="return confirm('Delete this specialization?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-3">Delete</button>
                                </form>
                            </div>
                        </div>

                        <form action="{{ route('admin.specializations.update', $spec) }}" method="POST" enctype="multipart/form-data" class="row g-2 align-items-end pt-2 border-top">
                            @csrf
                            @method('PUT')
                            <div class="col-md-4">
                                <label class="form-label small mb-1">Name</label>
                                <input type="text" name="name" value="{{ $spec->name }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small mb-1">Department</label>
                                <select name="department_id" class="form-select form-select-sm">
                                    <option value="">None</option>
                                    @foreach($departments as $dept)
                                        <option value="{{ $dept->id }}" @selected((int) $spec->department_id === (int) $dept->id)>{{ $dept->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small mb-1">Icon</label>
                                <input type="text" name="icon" value="{{ $spec->icon ?? 'bi-heart-pulse' }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small mb-1">Order</label>
                                <input type="number" name="sort_order" min="0" value="{{ $spec->sort_order }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-7">
                                <label class="form-label small mb-1">Description</label>
                                <input type="text" name="description" value="{{ $spec->description }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small mb-1">Image</label>
                                <input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-2">
                                <div class="form-check mb-1">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="specAct{{ $spec->id }}" @checked($spec->is_active)>
                                    <label class="form-check-label small" for="specAct{{ $spec->id }}">Active</label>
                                </div>
                                <button type="submit" class="btn btn-sm btn-primary w-100 rounded-3">Save</button>
                            </div>
                        </form>
                    </div>
                @empty
                    <p class="text-muted small mb-0">No specializations added yet.</p>
                @endforelse
            </div>
            <div class="mt-3">{{ $specializations->links() }}</div>
        </div>
    </div>
</div>
@endsection
