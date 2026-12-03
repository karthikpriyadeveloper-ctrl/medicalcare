@extends('layouts.app')

@section('title', $department->name . ' Department - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic'))
@section('meta_description', Str::limit($department->description ?: "Explore the {$department->name} department, specialist doctors, and outpatient services.", 160))

@section('content')
<x-page-header
    :title="$department->name"
    :subtitle="$department->description ?: 'Dedicated clinical expertise and attentive patient care.'"
    :breadcrumbs="['Departments' => route('departments.index'), $department->name => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        @if($department->specializations->isNotEmpty())
            <div class="mc-card p-4 mb-5">
                <h5 class="mb-3">Areas of Focus</h5>
                <div class="d-flex flex-wrap gap-2">
                    @foreach($department->specializations as $spec)
                        <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill px-3 py-2">{{ $spec->name }}</span>
                    @endforeach
                </div>
            </div>
        @endif

        <h3 class="mb-4">Doctors in {{ $department->name }}</h3>
        <div class="row g-4 mb-5">
            @forelse($department->doctors as $doctor)
                <div class="col-md-6 col-lg-4">
                    <x-doctor-card :doctor="$doctor" />
                </div>
            @empty
                <div class="col-12">
                    <div class="mc-card p-4 text-muted small">
                        Contact our clinic desk or <a href="{{ route('appointments.create') }}">request an appointment</a> to schedule with our {{ $department->name }} team.
                    </div>
                </div>
            @endforelse
        </div>

        @if($services->isNotEmpty())
            <h3 class="mb-4">Services in {{ $department->name }}</h3>
            <div class="row g-4">
                @foreach($services as $service)
                    <div class="col-md-6 col-lg-4">
                        <x-service-card :service="$service" />
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
