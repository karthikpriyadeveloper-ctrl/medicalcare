@extends('layouts.app')

@section('title', 'Medical Services - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic'))

@section('content')
<x-page-header
    title="Medical Services & Departments"
    subtitle="Comprehensive outpatient care, diagnostics, and specialized treatment programs."
    :breadcrumbs="['Services' => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        <div class="mc-card p-4 mb-4">
            <form action="{{ route('services.index') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Search Services</label>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search cardiac screening, pediatrics, checkup...">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Department</label>
                    <select name="department" class="form-select">
                        <option value="">All Departments</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept }}" @selected(request('department') === $dept)>{{ $dept }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn mc-btn-primary flex-grow-1"><i class="bi bi-search me-1"></i> Search</button>
                    @if(request()->hasAny(['search', 'department']))
                        <a href="{{ route('services.index') }}" class="btn btn-outline-secondary">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        @if($services->isEmpty())
            <div class="mc-card p-5 text-center">
                <h5>No Medical Services Match Your Search</h5>
                <a href="{{ route('services.index') }}" class="btn btn-outline-primary mt-2">View All Services</a>
            </div>
        @else
            <div class="row g-4">
                @foreach($services as $service)
                    <div class="col-md-6 col-lg-4">
                        <x-service-card :service="$service" />
                    </div>
                @endforeach
            </div>
            <div class="mt-4 d-flex justify-content-center">
                {{ $services->links() }}
            </div>
        @endif
    </div>
</section>
@endsection
