@extends('layouts.app')

@section('title', $clinicSettings['seo_services_title'] ?? ('Medical Services - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic')))
@section('meta_description', $clinicSettings['seo_services_description'] ?? ($clinicSettings['seo_default_description'] ?? ''))

@section('content')
<x-page-header
    title="Medical Services & Treatments"
    subtitle="Preventive checkups, clinical consultations, and outpatient medical care designed around your family."
    :breadcrumbs="['Services' => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        <form method="GET" class="mc-card p-3 p-md-4 mb-4">
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small fw-semibold mb-1">Search Services</label>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search treatments, checkups...">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Department</label>
                    <select name="department" class="form-select">
                        <option value="">All Departments</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept }}" @selected(request('department') === $dept)>{{ $dept }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn mc-btn-primary flex-grow-1">Filter</button>
                    @if(request()->hasAny(['search', 'department']))
                        <a href="{{ route('services.index') }}" class="btn btn-outline-secondary rounded-3">Reset</a>
                    @endif
                </div>
            </div>
        </form>

        <div class="row g-4">
            @forelse($services as $service)
                <div class="col-md-6 col-lg-4">
                    <x-service-card :service="$service" />
                </div>
            @empty
                <div class="col-12">
                    <div class="mc-card p-5 text-center text-muted">No services match your current filter.</div>
                </div>
            @endforelse
        </div>

        <div class="mt-4 d-flex justify-content-center">{{ $services->links() }}</div>
    </div>
</section>
@endsection
