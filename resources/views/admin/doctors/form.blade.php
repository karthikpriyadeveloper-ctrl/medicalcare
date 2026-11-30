@extends('layouts.admin')

@section('title', ($doctor->exists ? 'Edit Doctor' : 'Add Doctor') . ' - Medicare Admin')
@section('page-title', $doctor->exists ? 'Edit Doctor' : 'Add New Doctor')

@section('content')
<div class="mc-card p-4" style="max-width: 960px;">
    @if($departments->isEmpty())
        <div class="alert alert-info small d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <span><i class="bi bi-info-circle me-2"></i>No departments created yet. Department assignment is optional, or you can create Departments first.</span>
            <a href="{{ route('admin.departments.index') }}" class="btn btn-sm btn-outline-primary">Create Department</a>
        </div>
    @endif

    <form action="{{ $doctor->exists ? route('admin.doctors.update', $doctor) : route('admin.doctors.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @if($doctor->exists) @method('PUT') @endif

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Doctor Name <span class="text-danger">*</span></label>
                <input type="text" name="name" value="{{ old('name', $doctor->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Qualification <span class="text-danger">*</span></label>
                <input type="text" name="qualification" value="{{ old('qualification', $doctor->qualification) }}" class="form-control @error('qualification') is-invalid @enderror" required>
                @error('qualification') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Department</label>
                <select name="department_id" class="form-select @error('department_id') is-invalid @enderror">
                    <option value="">Select Department (Optional)</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" @selected((string) old('department_id', $doctor->department_id) === (string) $dept->id)>
                            {{ $dept->name }}@unless($dept->is_active) (Inactive)@endunless
                        </option>
                    @endforeach
                </select>
                @error('department_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Specialization <span class="text-danger">*</span></label>
                <input type="text" name="specialization" list="specializationSuggestions" value="{{ old('specialization', $doctor->specialization) }}" class="form-control @error('specialization') is-invalid @enderror" required>
                <datalist id="specializationSuggestions">
                    @foreach($specializations ?? [] as $spec)
                        <option value="{{ $spec->name }}">
                    @endforeach
                    @foreach($departments as $dept)
                        <option value="{{ $dept->specialization ?: $dept->name }}">
                    @endforeach
                </datalist>
                @error('specialization') <div class="invalid-feedback">{{ $message }}</div> @enderror
                @if(($specializations ?? collect())->isEmpty())
                    <div class="form-text"><a href="{{ route('admin.specializations.index') }}">Manage Specializations</a></div>
                @endif
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Experience (Years) <span class="text-danger">*</span></label>
                <input type="number" name="experience_years" min="0" max="80" value="{{ old('experience_years', $doctor->experience_years ?? 5) }}" class="form-control @error('experience_years') is-invalid @enderror" required>
                @error('experience_years') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Consultation Fee (₹) <span class="text-danger">*</span></label>
                <input type="number" step="0.01" name="consultation_fee" min="0" value="{{ old('consultation_fee', $doctor->consultation_fee ?? 500) }}" class="form-control @error('consultation_fee') is-invalid @enderror" required>
                @error('consultation_fee') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Monthly Salary (₹)</label>
                <input type="number" step="0.01" name="salary" min="0" value="{{ old('salary', $doctor->salary) }}" class="form-control @error('salary') is-invalid @enderror" placeholder="Optional staff salary">
                @error('salary') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Phone</label>
                <input type="text" name="phone" value="{{ old('phone', $doctor->phone) }}" class="form-control @error('phone') is-invalid @enderror">
                @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Email</label>
                <input type="email" name="email" value="{{ old('email', $doctor->email) }}" class="form-control @error('email') is-invalid @enderror">
                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12">
                <div class="border rounded-3 p-3 bg-light">
                    <div class="fw-semibold small mb-2"><i class="bi bi-person-lock me-1"></i>Doctor Portal Login Account (Optional)</div>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label small mb-1">Link Existing Doctor User Account</label>
                            <select name="user_id" class="form-select form-select-sm @error('user_id') is-invalid @enderror">
                                <option value="">-- None / Create Below --</option>
                                @foreach($doctorUsers ?? [] as $docUser)
                                    <option value="{{ $docUser->id }}" @selected((string) old('user_id', $doctor->user_id) === (string) $docUser->id)>
                                        {{ $docUser->name }} ({{ $docUser->email }})
                                    </option>
                                @endforeach
                            </select>
                            @error('user_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        @if(! $doctor->user_id)
                            <div class="col-md-6">
                                <label class="form-label small mb-1">Or Create New Login Password (requires Email above)</label>
                                <x-password-input name="login_password" size="sm" minlength="8" autocomplete="new-password" placeholder="Min 8 chars (optional)" />
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Display Available Time <span class="text-danger">*</span></label>
                <input type="text" name="available_time" value="{{ old('available_time', $doctor->available_time) }}" class="form-control @error('available_time') is-invalid @enderror" placeholder="09:00 AM - 05:00 PM" required>
                @error('available_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Profile Image</label>
                <input type="file" name="profile_image" id="doctorProfileImageInput" accept="image/jpeg,image/png,image/webp" class="form-control @error('profile_image') is-invalid @enderror">
                @error('profile_image') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="mt-2 d-flex align-items-center gap-2">
                    <img id="doctorProfileImagePreview"
                         src="{{ $doctor->image_url }}"
                         alt="{{ $doctor->name ?: 'Doctor preview' }}"
                         onerror="this.onerror=null;this.src='{{ asset('images/doctor-placeholder.svg') }}';"
                         style="width: 52px; height: 52px; object-fit: cover;"
                         class="rounded-circle border flex-shrink-0">
                    <span class="small text-muted">{{ $doctor->exists && $doctor->profile_image ? 'Current saved photo (stored persistently in database)' : 'Upload a JPG, PNG, or WebP portrait (max 3 MB)' }}</span>
                </div>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Slot Window Start <span class="text-danger">*</span></label>
                <input type="time" name="schedule_start" value="{{ old('schedule_start', $scheduleStart) }}" class="form-control @error('schedule_start') is-invalid @enderror" required>
                @error('schedule_start') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Slot Window End <span class="text-danger">*</span></label>
                <input type="time" name="schedule_end" value="{{ old('schedule_end', $scheduleEnd) }}" class="form-control @error('schedule_end') is-invalid @enderror" required>
                @error('schedule_end') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Slot Duration (mins) <span class="text-danger">*</span></label>
                <input type="number" name="slot_duration_minutes" min="10" max="120" value="{{ old('slot_duration_minutes', $slotDuration) }}" class="form-control @error('slot_duration_minutes') is-invalid @enderror" required>
                @error('slot_duration_minutes') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold">Available Days <span class="text-danger">*</span></label>
                <div class="d-flex flex-wrap gap-3">
                    @php $selectedDays = old('available_days', $doctor->available_days ?? ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday']); @endphp
                    @foreach($days as $day)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="available_days[]" value="{{ $day }}" id="day_{{ $day }}" @checked(in_array($day, $selectedDays, true))>
                            <label class="form-check-label" for="day_{{ $day }}">{{ $day }}</label>
                        </div>
                    @endforeach
                </div>
                @error('available_days') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold">Description / Bio</label>
                <textarea name="description" rows="4" class="form-control @error('description') is-invalid @enderror">{{ old('description', $doctor->description) }}</textarea>
                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 d-flex gap-4">
                <div class="form-check">
                    <input type="hidden" name="is_featured" value="0">
                    <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="docFeatured" @checked(old('is_featured', $doctor->is_featured))>
                    <label class="form-check-label fw-semibold" for="docFeatured">Featured on Homepage</label>
                </div>
                <div class="form-check">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="docActive" @checked(old('is_active', $doctor->is_active ?? true))>
                    <label class="form-check-label fw-semibold" for="docActive">Active</label>
                </div>
            </div>

            <div class="col-12 mt-3 d-flex gap-2">
                <button type="submit" class="btn mc-btn-primary px-4">{{ $doctor->exists ? 'Update Doctor' : 'Save Doctor' }}</button>
                <a href="{{ route('admin.doctors.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('doctorProfileImageInput');
    const preview = document.getElementById('doctorProfileImagePreview');
    if (input && preview) {
        input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (e) => {
                if (e.target?.result) {
                    preview.src = e.target.result;
                }
            };
            reader.readAsDataURL(file);
        });
    }
});
</script>
@endpush
