@extends('layouts.admin')

@section('title', ($doctor->exists ? 'Edit Doctor' : 'Add Doctor') . ' - Admin Panel')
@section('page-title', $doctor->exists ? 'Edit Doctor Profile' : 'Add New Doctor')

@section('content')
<form action="{{ $doctor->exists ? route('admin.doctors.update', $doctor) : route('admin.doctors.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @if($doctor->exists)
        @method('PUT')
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="mc-card p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Doctor Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $doctor->name) }}" class="form-control" placeholder="e.g. Dr. Ananya Rao" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Qualification <span class="text-danger">*</span></label>
                        <input type="text" name="qualification" value="{{ old('qualification', $doctor->qualification) }}" class="form-control" placeholder="e.g. MBBS, MD (Cardiology)" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Department</label>
                        <select name="department_id" class="form-select">
                            <option value="">-- Select Department --</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" @selected((string) old('department_id', $doctor->department_id) === (string) $dept->id)>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Specialization <span class="text-danger">*</span></label>
                        <input type="text" name="specialization" list="specializationOptions" value="{{ old('specialization', $doctor->specialization) }}" class="form-control" placeholder="e.g. Cardiology" required>
                        <datalist id="specializationOptions">
                            @foreach($specializations as $spec)
                                <option value="{{ $spec->name }}">
                            @endforeach
                        </datalist>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Experience (Years) <span class="text-danger">*</span></label>
                        <input type="number" name="experience_years" min="0" max="80" value="{{ old('experience_years', $doctor->experience_years ?? 0) }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Consultation Fee ({{ $clinicSettings['currency_symbol'] ?? '₹' }})</label>
                        <input type="number" step="0.01" min="0" name="consultation_fee" value="{{ old('consultation_fee', $doctor->consultation_fee ?? 0) }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Display Order</label>
                        <input type="number" min="0" max="9999" name="sort_order" value="{{ old('sort_order', $doctor->sort_order ?? 0) }}" class="form-control">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Consultation Information</label>
                        <input type="text" name="consultation_info" value="{{ old('consultation_info', $doctor->consultation_info) }}" class="form-control" placeholder="e.g. In-clinic & follow-up consultations">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Availability Timings <span class="text-danger">*</span></label>
                        <input type="text" name="available_time" value="{{ old('available_time', $doctor->available_time) }}" class="form-control" placeholder="e.g. Mon - Sat, 09:00 AM - 02:00 PM" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Available Days</label>
                        @php($selectedDays = old('available_days', $doctor->available_days ?? []))
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($days as $day)
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" name="available_days[]" value="{{ $day }}" id="day_{{ $day }}" @checked(in_array($day, (array) $selectedDays, true))>
                                    <label class="form-check-label small" for="day_{{ $day }}">{{ substr($day, 0, 3) }}</label>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Public Contact Phone (Optional)</label>
                        <input type="text" name="phone" value="{{ old('phone', $doctor->phone) }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Public Contact Email (Optional)</label>
                        <input type="email" name="email" value="{{ old('email', $doctor->email) }}" class="form-control">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Doctor Biography / Description</label>
                        <textarea name="description" rows="4" class="form-control" placeholder="Clinical background, areas of expertise, and patient care approach...">{{ old('description', $doctor->description) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="mc-card p-4">
                <h6 class="fw-bold mb-3">Doctor Photo &amp; Visibility</h6>
                <div class="text-center mb-3">
                    <img src="{{ $doctor->image_url }}" alt="Doctor Preview" class="rounded-3 border" style="width: 100%; max-height: 240px; object-fit: cover;">
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Upload Photo</label>
                    <input type="file" name="profile_image" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
                    <div class="form-text">JPG, PNG, or WebP up to 3 MB.</div>
                </div>

                @if($doctor->profile_image)
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="remove_profile_image" value="1" id="removeDocPhoto">
                        <label class="form-check-label small text-danger" for="removeDocPhoto">Remove uploaded photo</label>
                    </div>
                @endif

                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="docActive" @checked(old('is_active', $doctor->is_active ?? true))>
                    <label class="form-check-label fw-semibold" for="docActive">Active (Show on Public Website)</label>
                </div>

                <div class="form-check form-switch mb-4">
                    <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="docFeatured" @checked(old('is_featured', $doctor->is_featured))>
                    <label class="form-check-label fw-semibold" for="docFeatured">Featured on Home Page</label>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn mc-btn-primary">
                        <i class="bi bi-check-lg me-1"></i>{{ $doctor->exists ? 'Save Changes' : 'Add Doctor' }}
                    </button>
                    <a href="{{ route('admin.doctors.index') }}" class="btn btn-outline-secondary rounded-3">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
