@extends('layouts.admin')

@section('title', 'Departments & Specializations - Medicare Admin')
@section('page-title', 'Clinic Departments & Specializations')

@section('content')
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
                            <div class="col-md-2"><input type="text" name="code" value="{{ $dept->code }}" class="form-control form-control-sm" required></div>
                            <div class="col-md-4"><input type="text" name="name" value="{{ $dept->name }}" class="form-control form-control-sm" required></div>
                            <div class="col-md-3"><input type="text" name="specialization" value="{{ $dept->specialization }}" class="form-control form-control-sm" placeholder="Specialization"></div>
                            <div class="col-md-3">
                                <select name="head_doctor_id" class="form-select form-select-sm">
                                    <option value="">Head Doctor (Optional)</option>
                                    @foreach($doctors as $doc)
                                        <option value="{{ $doc->id }}" @selected($dept->head_doctor_id === $doc->id)>{{ $doc->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12"><input type="text" name="description" value="{{ $dept->description }}" class="form-control form-control-sm" placeholder="Department description..."></div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small">
                            <label><input type="checkbox" name="is_active" value="1" @checked($dept->is_active)> Active ({{ $dept->doctors_count }} doctors · {{ $dept->rooms_count }} rooms)</label>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                                <button type="submit" form="delete-dept-{{ $dept->id }}" class="btn btn-sm btn-outline-danger">Delete</button>
                            </div>
                        </div>
                    </form>
                    <form id="delete-dept-{{ $dept->id }}" method="POST" action="{{ route('admin.departments.destroy', $dept) }}" onsubmit="return confirm('Delete this department?');" class="d-none">
                        @csrf
                        @method('DELETE')
                    </form>
                </div>
            @empty
                <p class="text-muted small mb-0">No departments added yet. Add your clinic departments on the right.</p>
            @endforelse
            <div class="mt-3">{{ $departments->links() }}</div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="mc-card p-4">
            <h5 class="fw-bold mb-3">Add New Department</h5>
            <form method="POST" action="{{ route('admin.departments.store') }}" class="d-flex flex-column gap-2">
                @csrf
                <input type="text" name="code" class="form-control form-control-sm" placeholder="Code (e.g. GEN, CARD) *" required>
                <input type="text" name="name" class="form-control form-control-sm" placeholder="Department Name *" required>
                <input type="text" name="specialization" class="form-control form-control-sm" placeholder="Primary Specialization">
                <select name="head_doctor_id" class="form-select form-select-sm">
                    <option value="">Head Doctor (Optional)</option>
                    @foreach($doctors as $doc)
                        <option value="{{ $doc->id }}">{{ $doc->name }}</option>
                    @endforeach
                </select>
                <textarea name="description" rows="2" class="form-control form-control-sm" placeholder="Description"></textarea>
                <button type="submit" class="btn btn-primary btn-sm mt-1">Add Department</button>
            </form>
        </div>
    </div>
</div>
@endsection
