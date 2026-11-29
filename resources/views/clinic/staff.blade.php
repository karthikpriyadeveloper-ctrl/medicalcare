@extends($panelLayout ?? 'layouts.panel', ['panelRole' => $panelRole ?? 'nurse'])

@section('title', 'Clinic Doctors & Nurses - Medicare Clinic')
@section('page-title', 'Clinic Doctors & Nurses')

@php $sectionName = ($panelLayout ?? '') === 'layouts.dashboard' ? 'dashboard-content' : 'content'; @endphp

@section($sectionName)
<div class="mc-card p-4 mb-4">
    <h5 class="mb-3"><i class="bi bi-clipboard2-heart text-primary me-2"></i>Our Clinic Doctors ({{ $doctors->count() }})</h5>
    <div class="row g-3">
        @foreach($doctors as $doctor)
            <div class="col-md-6">
                <div class="border rounded-3 p-3 h-100 bg-light">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <div>
                            <div class="fw-bold">{{ $doctor->name }}</div>
                            <div class="small text-primary fw-semibold">{{ $doctor->specialization }}</div>
                        </div>
                        <span class="badge bg-success-subtle text-success-emphasis">Fee: ₹{{ number_format((float) $doctor->consultation_fee, 0) }}</span>
                    </div>
                    <div class="small text-muted mb-1">{{ $doctor->qualification }} &bull; {{ $doctor->experience_years }} yrs exp</div>
                    <div class="small text-secondary"><i class="bi bi-clock me-1"></i>{{ $doctor->available_time }}</div>
                    @if($doctor->phone)
                        <div class="small text-secondary"><i class="bi bi-telephone me-1"></i>{{ $doctor->phone }}</div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>

<div class="mc-card p-4">
    <h5 class="mb-3"><i class="bi bi-heart-pulse text-success me-2"></i>Our Clinic Nurses ({{ $nurses->count() }})</h5>
    <div class="row g-3">
        @forelse($nurses as $nurse)
            <div class="col-md-6">
                <div class="border rounded-3 p-3 h-100 bg-light">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <div>
                            <div class="fw-bold">{{ $nurse->name }}</div>
                            <div class="small text-success fw-semibold">{{ $nurse->qualification }}</div>
                        </div>
                        <span class="badge bg-info-subtle text-info-emphasis">{{ $nurse->experience_years }} yrs exp</span>
                    </div>
                    <div class="small text-secondary"><i class="bi bi-clock me-1"></i>Shift: {{ $nurse->shift }}</div>
                    @if($nurse->phone)
                        <div class="small text-secondary"><i class="bi bi-telephone me-1"></i>{{ $nurse->phone }}</div>
                    @endif
                </div>
            </div>
        @empty
            <p class="small text-muted mb-0">No active nurses listed yet.</p>
        @endforelse
    </div>
</div>
@endsection
