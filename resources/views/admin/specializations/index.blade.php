@extends('layouts.admin')

@section('title', 'Specializations - Medicare Admin')
@section('page-title', 'Medical Specializations')

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="mc-card p-4">
            <h5 class="fw-bold mb-3">Clinic Specializations</h5>
            @forelse($specializations as $spec)
                <div class="border rounded-3 p-3 mb-3">
                    <form method="POST" action="{{ route('admin.specializations.update', $spec) }}">
                        @csrf
                        @method('PUT')
                        <div class="row g-2 mb-2">
                            <div class="col-md-5">
                                <input type="text" name="name" value="{{ $spec->name }}" class="form-control form-control-sm" placeholder="Specialization Name *" required>
                            </div>
                            <div class="col-md-4">
                                <select name="department_id" class="form-select form-select-sm">
                                    <option value="">No Department (Optional)</option>
                                    @foreach($departments as $dept)
                                        <option value="{{ $dept->id }}" @selected($spec->department_id === $dept->id)>
                                            {{ $dept->name }}@unless($dept->is_active) (Inactive)@endunless
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <input type="text" name="description" value="{{ $spec->description }}" class="form-control form-control-sm" placeholder="Short note">
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small">
                            <label class="mb-0">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" @checked($spec->is_active)> Active
                            </label>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                                <button type="submit" form="delete-spec-{{ $spec->id }}" class="btn btn-sm btn-outline-danger">Delete</button>
                            </div>
                        </div>
                    </form>
                    <form id="delete-spec-{{ $spec->id }}" method="POST" action="{{ route('admin.specializations.destroy', $spec) }}" onsubmit="return confirm('Delete this specialization? Existing doctor records will keep their text specialization.');" class="d-none">
                        @csrf
                        @method('DELETE')
                    </form>
                </div>
            @empty
                <p class="text-muted small mb-0">No specializations added yet. Add medical specializations (e.g. Cardiology, Pediatrics, General Medicine) on the right.</p>
            @endforelse
            <div class="mt-3">{{ $specializations->links() }}</div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="mc-card p-4">
            <h5 class="fw-bold mb-2">Add Specialization</h5>
            <p class="text-muted small mb-3">Specializations appear as suggestions when creating Doctors, Departments, and Services.</p>
            <form method="POST" action="{{ route('admin.specializations.store') }}" class="d-flex flex-column gap-2">
                @csrf
                <input type="text" name="name" value="{{ old('name') }}" class="form-control form-control-sm" placeholder="Specialization Name (e.g. Cardiology) *" maxlength="120" required>
                <select name="department_id" class="form-select form-select-sm">
                    <option value="">Link Department (Optional)</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" @selected((string) old('department_id') === (string) $dept->id)>{{ $dept->name }}</option>
                    @endforeach
                </select>
                @if($departments->isEmpty())
                    <div class="form-text mt-0">
                        No departments yet. <a href="{{ route('admin.departments.index') }}">Create a Department</a> (optional).
                    </div>
                @endif
                <textarea name="description" rows="2" class="form-control form-control-sm" placeholder="Description (Optional)">{{ old('description') }}</textarea>
                <label class="small mt-1">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', '1') == '1')> Active
                </label>
                <button type="submit" class="btn btn-primary btn-sm mt-1">Add Specialization</button>
            </form>
        </div>
    </div>
</div>
@endsection
