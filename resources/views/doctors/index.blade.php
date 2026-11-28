@extends('layouts.app')

@section('title', 'Our Doctors - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic'))

@section('content')
<x-page-header
    title="Our Specialist Doctors"
    subtitle="Find experienced, board-certified physicians across major medical specialties."
    :breadcrumbs="['Doctors' => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        <div class="mc-card p-4 mb-4">
            <form action="{{ route('doctors.index') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Search Doctor</label>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search by name, qualification, or specialty...">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Specialization</label>
                    <select name="specialization" class="form-select">
                        <option value="">All Specializations</option>
                        @foreach($specializations as $spec)
                            <option value="{{ $spec }}" @selected(request('specialization') === $spec)>{{ $spec }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn mc-btn-primary flex-grow-1"><i class="bi bi-search me-1"></i> Filter</button>
                    @if(request()->hasAny(['search', 'specialization']))
                        <a href="{{ route('doctors.index') }}" class="btn btn-outline-secondary">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        @if($doctors->isEmpty())
            <div class="mc-card p-5 text-center">
                <i class="bi bi-person-x fs-1 text-muted mb-3 d-block"></i>
                <h5>No Doctors Found</h5>
                <p class="text-muted mb-3">Try adjusting your search keywords or specialization filter.</p>
                <a href="{{ route('doctors.index') }}" class="btn btn-outline-primary">Show All Doctors</a>
            </div>
        @else
            <div class="row g-4">
                @foreach($doctors as $doctor)
                    <div class="col-sm-6 col-lg-4">
                        <x-doctor-card :doctor="$doctor" />
                    </div>
                @endforeach
            </div>
            <div class="mt-4 d-flex justify-content-center">
                {{ $doctors->links() }}
            </div>
        @endif

        @if(isset($nurses) && $nurses->isNotEmpty())
            <div class="mt-5 pt-4 border-top">
                <div class="mb-4">
                    <span class="text-success fw-bold text-uppercase small">Clinic Care Team</span>
                    <h3 class="mt-1 mb-0">Our Qualified Clinic Nurses</h3>
                </div>
                <div class="row g-4">
                    @foreach($nurses as $nurse)
                        <div class="col-sm-6 col-lg-4">
                            <div class="mc-card p-4 h-100">
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <div class="mc-icon-box bg-success-subtle text-success rounded-circle"><i class="bi bi-heart-pulse"></i></div>
                                    <div>
                                        <h5 class="mb-0">{{ $nurse->name }}</h5>
                                        <div class="small text-success fw-semibold">{{ $nurse->qualification }}</div>
                                    </div>
                                </div>
                                <div class="small text-secondary d-grid gap-1">
                                    <div><i class="bi bi-award text-primary me-1"></i>{{ $nurse->experience_years }} Years Clinical Experience</div>
                                    <div><i class="bi bi-clock text-primary me-1"></i>Shift: {{ $nurse->shift }}</div>
                                    @if($nurse->phone)
                                        <div><i class="bi bi-telephone text-primary me-1"></i>{{ $nurse->phone }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
