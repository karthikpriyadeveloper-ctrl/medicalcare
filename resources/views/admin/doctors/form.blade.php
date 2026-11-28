@extends('layouts.admin')

@section('title', ($doctor->exists ? 'Edit Doctor' : 'Add Doctor') . ' - Medicare Admin')
@section('page-title', $doctor->exists ? 'Edit Doctor' : 'Add New Doctor')

@section('content')
<div class="mc-card p-4" style="max-width: 960px;">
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
                <select name="department_id" class="form-select">
                    <option value="">Select Department</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" @selected((string) old('department_id', $doctor->department_id) === (string) $dept->id)>{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Specialization <span class="text-danger">*</span></label>
                <input type="text" name="specialization" list="specializationSuggestions" value="{{ old('specialization', $doctor->specialization) }}" class="form-control @error('specialization') is-invalid @enderror" required>
                <datalist id="specializationSuggestions">
                    @foreach($departments as $dept)
                        <option value="{{ $dept->specialization ?: $dept->name }}">
                    @endforeach
                </datalist>
                @error('specialization') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Experience (Years) <span class="text-danger">*</span></label>
                <input type="number" name="experience_years" min="0" value="{{ old('experience_years', $doctor->experience_years ?? 5) }}" class="form-control @error('experience_years') is-invalid @enderror" required>
                @error('experience_years') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Consultation Fee (₹) <span class="text-danger">*</span></label>
                <input type="number" step="0.01" name="consultation_fee" min="0" value="{{ old('consultation_fee', $doctor->consultation_fee ?? 500) }}" class="form-control @error('consultation_fee') is-invalid @enderror" required>
                @error('consultation_fee') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Monthly Salary (₹)</label>
                <input type="number" step="0.01" name="salary" min="0" value="{{ old('salary', $doctor->salary) }}" class="form-control" placeholder="Optional staff salary">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Phone</label>
                <input type="text" name="phone" value="{{ old('phone', $doctor->phone) }}" class="form-control">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Email</label>
                <input type="email" name="email" value="{{ old('email', $doctor->email) }}" class="form-control">
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Display Available Time <span class="text-danger">*</span></label>
                <input type="text" name="available_time" value="{{ old('available_time', $doctor->available_time) }}" class="form-control" placeholder="09:00 AM - 05:00 PM" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Profile Image</label>
                <input type="file" name="profile_image" accept="image/*" class="form-control @error('profile_image') is-invalid @enderror">
                @error('profile_image') <div class="invalid-feedback">{{ $message }}</div> @enderror
                @if($doctor->exists && $doctor->profile_image)
                    <div class="mt-2 d-flex align-items-center gap-2">
                        <img src="{{ $doctor->image_url }}" alt="{{ $doctor->name }}" style="width: 48px; height: 48px; object-fit: cover;" class="rounded-circle border">
                        <span class="small text-muted">Current profile photo</span>
                    </div>
                @endif
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Slot Window Start <span class="text-danger">*</span></label>
                <input type="time" name="schedule_start" value="{{ old('schedule_start', $scheduleStart) }}" class="form-control @error('schedule_start') is-invalid @enderror" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Slot Window End <span class="text-danger">*</span></label>
                <input type="time" name="schedule_end" value="{{ old('schedule_end', $scheduleEnd) }}" class="form-control @error('schedule_end') is-invalid @enderror" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Slot Duration (mins) <span class="text-danger">*</span></label>
                <input type="number" name="slot_duration_minutes" min="10" max="120" value="{{ old('slot_duration_minutes', $slotDuration) }}" class="form-control" required>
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
                <textarea name="description" rows="4" class="form-control">{{ old('description', $doctor->description) }}</textarea>
            </div>

            <div class="col-12 d-flex gap-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="docFeatured" @checked(old('is_featured', $doctor->is_featured))>
                    <label class="form-check-label fw-semibold" for="docFeatured">Featured on Homepage</label>
                </div>
                <div class="form-check">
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
