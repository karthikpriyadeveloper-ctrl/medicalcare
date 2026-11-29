@extends('layouts.admin')

@section('title', 'Doctor Schedules - Medicare Admin')
@section('page-title', 'Doctor Availability & Slot Schedules')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h5 class="fw-bold mb-1">Manage Doctor Consultation Schedules</h5>
        <p class="text-muted small mb-0">Configure weekly consultation days, slot windows, and appointment durations for each doctor.</p>
    </div>
    <a href="{{ route('admin.doctors.create') }}" class="btn mc-btn-primary btn-sm">
        <i class="bi bi-person-plus me-1"></i> Add Doctor
    </a>
</div>

@forelse($doctors as $doctor)
    @php
        $firstSchedule = $doctor->schedules->first();
        $start = $firstSchedule ? substr($firstSchedule->start_time, 0, 5) : '09:00';
        $end = $firstSchedule ? substr($firstSchedule->end_time, 0, 5) : '17:00';
        $duration = $firstSchedule?->slot_duration_minutes ?? 30;
        $selectedDays = $doctor->available_days ?? [];
    @endphp
    <div class="mc-card p-4 mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h6 class="fw-bold mb-0">
                    {{ $doctor->name }}
                    <span class="badge {{ $doctor->is_active ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }} ms-1">
                        {{ $doctor->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </h6>
                <small class="text-muted">{{ $doctor->specialization }}@if($doctor->department) · {{ $doctor->department->name }}@endif</small>
            </div>
            <a href="{{ route('admin.doctors.edit', $doctor) }}" class="btn btn-sm btn-outline-secondary">Edit Full Profile</a>
        </div>

        <form method="POST" action="{{ route('admin.doctors.schedules.update', $doctor) }}">
            @csrf
            @method('PUT')
            <div class="row g-2 mb-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Display Hours *</label>
                    <input type="text" name="available_time" value="{{ $doctor->available_time }}" class="form-control form-control-sm" placeholder="09:00 AM - 05:00 PM" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Start Time *</label>
                    <input type="time" name="schedule_start" value="{{ $start }}" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">End Time *</label>
                    <input type="time" name="schedule_end" value="{{ $end }}" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Slot (mins) *</label>
                    <input type="number" name="slot_duration_minutes" min="10" max="120" value="{{ $duration }}" class="form-control form-control-sm" required>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex flex-wrap gap-3">
                    @foreach($days as $day)
                        <div class="form-check form-check-inline m-0">
                            <input class="form-check-input" type="checkbox" name="available_days[]" value="{{ $day }}" id="sched_{{ $doctor->id }}_{{ $day }}" @checked(in_array($day, $selectedDays, true))>
                            <label class="form-check-label small" for="sched_{{ $doctor->id }}_{{ $day }}">{{ substr($day, 0, 3) }}</label>
                        </div>
                    @endforeach
                </div>
                <button type="submit" class="btn btn-sm btn-primary px-3">Save Schedule</button>
            </div>
        </form>
    </div>
@empty
    <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div><i class="bi bi-exclamation-triangle me-2"></i>No doctors exist yet. Add at least one Doctor before configuring consultation schedules.</div>
        <a href="{{ route('admin.doctors.create') }}" class="btn btn-sm btn-warning">Add Doctor</a>
    </div>
@endforelse
@endsection
