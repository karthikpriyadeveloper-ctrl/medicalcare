@extends('layouts.admin')

@section('title', 'Manage Nurses - Medicare Admin')
@section('page-title', 'Manage Clinic Nurses')

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="mc-card p-4">
            <h5 class="mb-3">Clinic Nursing Staff</h5>
            @forelse($nurses as $nurse)
                <div class="border rounded-3 p-3 mb-3">
                    <form action="{{ route('admin.nurses.update', $nurse) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="row g-2 mb-2">
                            <div class="col-md-4"><input type="text" name="name" value="{{ $nurse->name }}" class="form-control form-control-sm" required></div>
                            <div class="col-md-4"><input type="text" name="phone" value="{{ $nurse->phone }}" class="form-control form-control-sm" required></div>
                            <div class="col-md-4"><input type="email" name="email" value="{{ $nurse->email }}" class="form-control form-control-sm" required></div>
                            <div class="col-md-4"><input type="text" name="qualification" value="{{ $nurse->qualification }}" class="form-control form-control-sm" required></div>
                            <div class="col-md-3"><input type="text" name="shift" value="{{ $nurse->shift }}" class="form-control form-control-sm" required></div>
                            <div class="col-md-2"><input type="number" min="0" name="experience_years" value="{{ $nurse->experience_years }}" class="form-control form-control-sm" placeholder="Exp" required></div>
                            <div class="col-md-3"><input type="number" step="0.01" min="0" name="salary" value="{{ $nurse->salary }}" class="form-control form-control-sm" placeholder="Salary ₹"></div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <label class="small"><input type="checkbox" name="is_active" value="1" @checked($nurse->is_active)> Active</label>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                                <button type="submit" form="delete-nurse-{{ $nurse->id }}" class="btn btn-sm btn-outline-danger">Delete</button>
                            </div>
                        </div>
                    </form>
                    <form id="delete-nurse-{{ $nurse->id }}" action="{{ route('admin.nurses.destroy', $nurse) }}" method="POST" onsubmit="return confirm('Remove this nurse?');" class="d-none">
                        @csrf
                        @method('DELETE')
                    </form>
                </div>
            @empty
                <p class="text-muted small mb-0">No nurses added yet.</p>
            @endforelse
            <div class="mt-3">{{ $nurses->links() }}</div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="mc-card p-4">
            <h5 class="mb-3">Add New Nurse</h5>
            <form action="{{ route('admin.nurses.store') }}" method="POST">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Phone (For Nurse Login) <span class="text-danger">*</span></label>
                    <input type="tel" name="phone" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Qualification</label>
                    <input type="text" name="qualification" value="B.Sc Nursing" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Shift Timings</label>
                    <input type="text" name="shift" value="08:30 AM - 08:30 PM" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Experience (Years)</label>
                    <input type="number" name="experience_years" value="4" min="0" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Monthly Salary (₹)</label>
                    <input type="number" step="0.01" name="salary" min="0" class="form-control" placeholder="e.g. 22000">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Department</label>
                    <select name="department_id" class="form-select">
                        <option value="">General</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Login Password <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control" minlength="6" required>
                </div>
                <button type="submit" class="btn mc-btn-primary w-100">Add Nurse</button>
            </form>
        </div>
    </div>
</div>
@endsection
