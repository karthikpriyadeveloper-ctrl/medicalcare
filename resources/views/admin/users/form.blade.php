@extends('layouts.admin')

@section('title', ($user->exists ? 'Edit Staff User' : 'Add Staff User') . ' - Medicare Clinic')
@section('page-title', $user->exists ? 'Edit User Account' : 'Create Staff Account')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="mc-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="mb-0 fw-bold">{{ $user->exists ? "Edit {$user->name}" : 'New Clinic Staff Member' }}</h5>
                <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Back to Users
                </a>
            </div>

            <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}">
                @csrf
                @if($user->exists)
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" required>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Phone Number <span class="text-danger">*</span></label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control @error('phone') is-invalid @enderror" placeholder="+91 98100 00000" required>
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Role <span class="text-danger">*</span></label>
                        <select name="role" class="form-select @error('role') is-invalid @enderror" required>
                            @foreach($assignableRoles as $roleOption)
                                <option value="{{ $roleOption->value }}" @selected(old('role', $user->role?->value) === $roleOption->value)>
                                    {{ $roleOption->label() }}
                                </option>
                            @endforeach
                            @if($user->exists && $user->isPatient())
                                <option value="patient" @selected(old('role', $user->role?->value) === 'patient')>Patient</option>
                            @endif
                        </select>
                        @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Gender</label>
                        <select name="gender" class="form-select @error('gender') is-invalid @enderror">
                            <option value="">Not specified</option>
                            @foreach(['Male', 'Female', 'Other'] as $gender)
                                <option value="{{ $gender }}" @selected(old('gender', $user->gender) === $gender)>{{ $gender }}</option>
                            @endforeach
                        </select>
                        @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Department</label>
                        <select name="department_id" class="form-select">
                            <option value="">None / General</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" @selected((string) old('department_id', $user->department_id) === (string) $dept->id)>
                                    {{ $dept->name }}@unless($dept->is_active) (Inactive)@endunless
                                </option>
                            @endforeach
                        </select>
                        @if($departments->isEmpty())
                            <div class="form-text">No departments configured yet (optional). <a href="{{ route('admin.departments.index') }}">Create a Department</a>.</div>
                        @endif
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Qualification</label>
                        <input type="text" name="qualification" value="{{ old('qualification', $user->qualification) }}" class="form-control" placeholder="B.Pharm / DMLT / B.Sc">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Experience (Years)</label>
                        <input type="number" min="0" max="80" name="experience_years" value="{{ old('experience_years', $user->experience_years) }}" class="form-control">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Monthly Salary (₹)</label>
                        <input type="number" step="0.01" min="0" name="salary" value="{{ old('salary', $user->salary) }}" class="form-control" placeholder="25000">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Shift Timings</label>
                        <input type="text" name="shift" value="{{ old('shift', $user->shift) }}" class="form-control" placeholder="09:00 AM - 06:00 PM">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Joining Date</label>
                        <input type="date" name="joining_date" value="{{ old('joining_date', $user->joining_date?->format('Y-m-d')) }}" class="form-control">
                    </div>

                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true))>
                            <label class="form-check-label fw-semibold" for="is_active">Account Active (Can Log In)</label>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Password {!! $user->exists ? '<span class="text-muted small">(Leave blank to keep current)</span>' : '<span class="text-danger">*</span>' !!}
                        </label>
                        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" {{ $user->exists ? '' : 'required' }}>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Confirm Password</label>
                        <input type="password" name="password_confirmation" class="form-control" {{ $user->exists ? '' : 'required' }}>
                    </div>
                </div>

                <div class="mt-4 d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-check-lg me-1"></i> {{ $user->exists ? 'Save Changes' : 'Create User' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
