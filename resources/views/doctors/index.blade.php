@extends('layouts.app')

@section('title', $clinicSettings['seo_doctors_title'] ?? ('Our Doctors - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic')))
@section('meta_description', $clinicSettings['seo_doctors_description'] ?? ($clinicSettings['seo_default_description'] ?? ''))

@section('content')
<x-page-header
    title="Our Medical Specialists"
    subtitle="Experienced doctors dedicated to ethical clinical judgment and personalized patient care."
    :breadcrumbs="['Doctors' => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        <form method="GET" class="mc-card p-3 p-md-4 mb-4">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Search Doctor</label>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Name, qualification, specialty...">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Department</label>
                    <select name="department_id" class="form-select">
                        <option value="">All Departments</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" @selected((string) request('department_id') === (string) $dept->id)>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Specialization</label>
                    <select name="specialization" class="form-select">
                        <option value="">All Specializations</option>
                        @foreach($specializations as $spec)
                            <option value="{{ $spec }}" @selected(request('specialization') === $spec)>{{ $spec }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn mc-btn-primary flex-grow-1">Filter</button>
                    @if(request()->hasAny(['search', 'department_id', 'specialization']))
                        <a href="{{ route('doctors.index') }}" class="btn btn-outline-secondary rounded-3">Reset</a>
                    @endif
                </div>
            </div>
        </form>

        <div class="row g-4">
            @forelse($doctors as $doctor)
                <div class="col-md-6 col-lg-4">
                    <x-doctor-card :doctor="$doctor" />
                </div>
            @empty
                <div class="col-12">
                    <div class="mc-card p-5 text-center text-muted">
                        <i class="bi bi-person-badge fs-1 text-primary d-block mb-2"></i>
                        No matching doctors found. Try clearing your filters or contact the clinic directly.
                    </div>
                </div>
            @endforelse
        </div>

        <div class="mt-4 d-flex justify-content-center">{{ $doctors->links() }}</div>
    </div>
</section>
@endsection
