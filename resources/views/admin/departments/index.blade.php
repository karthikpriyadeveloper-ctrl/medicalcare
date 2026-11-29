@extends('layouts.admin')

@section('title', 'Departments - Medicare Admin')
@section('page-title', 'Clinic Departments')

@section('content')
<div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 rounded-3">
    <div class="small">
        <i class="bi bi-diagram-3 me-2"></i>
        <strong>Setup Order:</strong> Create your clinic <strong>Departments</strong> first (no Head Doctor needed), then add <strong>Doctors</strong> and assign them to a Department, and finally assign a <strong>Head Doctor</strong>.
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.doctors.create') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-person-plus me-1"></i>Add Doctor</a>
        <a href="{{ route('admin.departments.heads') }}" class="btn btn-sm btn-primary"><i class="bi bi-award me-1"></i>Assign Head Doctors</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="mc-card p-4">
            <h5 class="fw-bold mb-3">Clinic Departments</h5>
            @forelse($departments as $dept)
                <div class="border rounded-3 p-3 mb-3">
                    <form method="POST" action="{{ route('admin.departments.update', $dept) }}">
                        @csrf
                        @method('PUT')
                        <div class="row g-2 mb-2">
                            <div class="col-md-2"><input type="text" name="code" value="{{ $dept->code }}" class="form-control form-control-sm" placeholder="Code" required></div>
                            <div class="col-md-4"><input type="text" name="name" value="{{ $dept->name }}" class="form-control form-control-sm" placeholder="Department Name" required></div>
                            <div class="col-md-3">
                                <input type="text" name="specialization" list="deptSpecializationList" value="{{ $dept->specialization }}" class="form-control form-control-sm" placeholder="Specialization (Opt)">
                            </div>
                            <div class="col-md-3">
                                <select name="head_doctor_id" class="form-select form-select-sm" title="Head Doctor (Optional)">
                                    <option value="">No Head Doctor (Optional)</option>
                                    @foreach($doctors as $doc)
                                        <option value="{{ $doc->id }}" @selected($dept->head_doctor_id === $doc->id)>
                                            {{ $doc->name }}@unless($doc->is_active) (Inactive)@endunless
                                        </option>
                                    @endforeach
                                </select>
                                @if($doctors->isEmpty())
                                    <div class="form-text mt-1" style="font-size: 0.72rem;">
                                        No doctors yet. <a href="{{ route('admin.doctors.create') }}">Add a Doctor</a> first.
                                    </div>
                                @endif
                            </div>
                            <div class="col-12"><input type="text" name="description" value="{{ $dept->description }}" class="form-control form-control-sm" placeholder="Department description..."></div>
                        </div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small">
                            <label class="mb-0">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" @checked($dept->is_active)>
                                Active ({{ $dept->doctors_count }} doctors · {{ $dept->nurses_count }} nurses · {{ $dept->rooms_count }} rooms)
                            </label>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                                <button type="submit" form="delete-dept-{{ $dept->id }}" class="btn btn-sm btn-outline-danger">Delete</button>
                            </div>
                        </div>
                    </form>
                    <form id="delete-dept-{{ $dept->id }}" method="POST" action="{{ route('admin.departments.destroy', $dept) }}" onsubmit="return confirm('Delete this department? Linked doctors, nurses, and rooms will remain intact with no department assigned.');" class="d-none">
                        @csrf
                        @method('DELETE')
                    </form>
                </div>
            @empty
                <p class="text-muted small mb-0">No departments added yet. Create your first department on the right.</p>
            @endforelse
            <div class="mt-3">{{ $departments->links() }}</div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="mc-card p-4">
            <h5 class="fw-bold mb-2">Add New Department</h5>
            <p class="text-muted small mb-3">Head Doctor is optional and can be assigned after you add Doctors.</p>
            <form method="POST" action="{{ route('admin.departments.store') }}" class="d-flex flex-column gap-2">
                @csrf
                <input type="text" name="code" value="{{ old('code') }}" class="form-control form-control-sm" placeholder="Code (e.g. GEN, CARD) *" maxlength="30" required>
                <input type="text" name="name" value="{{ old('name') }}" class="form-control form-control-sm" placeholder="Department Name *" maxlength="120" required>
                <input type="text" name="specialization" list="deptSpecializationList" value="{{ old('specialization') }}" class="form-control form-control-sm" placeholder="Primary Specialization (Optional)">
                <textarea name="description" rows="2" class="form-control form-control-sm" placeholder="Description (Optional)">{{ old('description') }}</textarea>
                <label class="small mt-1">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', '1') == '1')> Active
                </label>
                <button type="submit" class="btn btn-primary btn-sm mt-1">Add Department</button>
            </form>
        </div>
    </div>
</div>

<datalist id="deptSpecializationList">
    @foreach($specializations as $spec)
        <option value="{{ $spec->name }}">
    @endforeach
</datalist>
@endsection
