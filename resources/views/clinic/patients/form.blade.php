@php
    $layout = auth()->user()->isAdmin() || auth()->user()->isSuperAdmin() ? 'layouts.admin' : 'layouts.panel';
@endphp
@extends($layout)

@section('title', ($patient->exists ? 'Edit Patient' : 'Register Patient') . ' - Medicare Clinic')
@section('page-title', $patient->exists ? "Edit Patient: {$patient->name}" : 'Register New Patient')

@section('content')
<div class="mc-card p-4" style="max-width: 960px;">
    <form method="POST" action="{{ $patient->exists ? route('clinic.patients.update', $patient) : route('clinic.patients.store') }}">
        @csrf
        @if($patient->exists)
            @method('PUT')
        @endif

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                <input type="text" name="name" value="{{ old('name', $patient->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Phone Number <span class="text-danger">*</span></label>
                <input type="text" name="phone" value="{{ old('phone', $patient->phone) }}" class="form-control @error('phone') is-invalid @enderror" required>
                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Email</label>
                <input type="email" name="email" value="{{ old('email', $patient->email) }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Date of Birth</label>
                <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $patient->date_of_birth?->format('Y-m-d')) }}" class="form-control">
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold">Age</label>
                <input type="number" name="age" min="0" max="130" value="{{ old('age', $patient->age) }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Gender</label>
                <select name="gender" class="form-select">
                    <option value="">Select</option>
                    @foreach(['Male', 'Female', 'Other'] as $g)
                        <option value="{{ $g }}" @selected(old('gender', $patient->gender) === $g)>{{ $g }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Blood Group</label>
                <select name="blood_group" class="form-select">
                    <option value="">Unknown</option>
                    @foreach(['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bg)
                        <option value="{{ $bg }}" @selected(old('blood_group', $patient->blood_group) === $bg)>{{ $bg }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label fw-semibold">Emergency Contact Name</label>
                <input type="text" name="emergency_contact_name" value="{{ old('emergency_contact_name', $patient->emergency_contact_name) }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Emergency Contact Phone</label>
                <input type="text" name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $patient->emergency_contact_phone) }}" class="form-control">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Known Allergies</label>
                <textarea name="allergies" rows="2" class="form-control" placeholder="Drug, food, or latex allergies...">{{ old('allergies', $patient->allergies) }}</textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Chronic Conditions</label>
                <textarea name="chronic_conditions" rows="2" class="form-control" placeholder="Hypertension, Type 2 Diabetes, Asthma...">{{ old('chronic_conditions', $patient->chronic_conditions) }}</textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Insurance Provider</label>
                <input type="text" name="insurance_provider" value="{{ old('insurance_provider', $patient->insurance_provider) }}" class="form-control">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Insurance Policy #</label>
                <input type="text" name="insurance_number" value="{{ old('insurance_number', $patient->insurance_number) }}" class="form-control">
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Residential Address</label>
                <textarea name="address" rows="2" class="form-control">{{ old('address', $patient->address) }}</textarea>
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Clinical Notes</label>
                <textarea name="notes" rows="2" class="form-control" placeholder="General remarks or administrative notes...">{{ old('notes', $patient->notes) }}</textarea>
            </div>
            <div class="col-12">
                <div class="form-check form-switch">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" id="patientActive" name="is_active" value="1" @checked(old('is_active', $patient->is_active ?? true))>
                    <label class="form-check-label fw-semibold" for="patientActive">Active Patient Profile</label>
                </div>
            </div>
        </div>

        <div class="mt-4 d-flex justify-content-end gap-2">
            <a href="{{ route('clinic.patients.index') }}" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary px-4">
                <i class="bi bi-check-lg me-1"></i> {{ $patient->exists ? 'Save Patient' : 'Register Patient' }}
            </button>
        </div>
    </form>
</div>
@endsection
