@props([
    'doctor',
    'showDetails' => true,
])

<div class="mc-card mc-card-hover h-100 d-flex flex-column overflow-hidden">
    <img src="{{ $doctor->image_url }}"
         alt="{{ $doctor->name }}"
         loading="lazy"
         onerror="this.onerror=null;this.src='{{ asset('images/doctor-placeholder.svg') }}';"
         class="mc-doctor-img">
    <div class="p-3 p-md-4 d-flex flex-column flex-grow-1">
        <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
            <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill px-3 py-1">
                {{ $doctor->specialization }}
            </span>
            @if($showDetails && (float) $doctor->consultation_fee > 0)
                <span class="small fw-bold text-primary">₹{{ number_format((float) $doctor->consultation_fee, 0) }}</span>
            @endif
        </div>
        <h5 class="mb-1">{{ $doctor->name }}</h5>
        <p class="small text-muted mb-2">{{ $doctor->qualification }}</p>
        <div class="small text-secondary d-grid gap-1 mb-3">
            @if($showDetails)
                <div><i class="bi bi-award text-primary me-1"></i> {{ $doctor->experience_years }} Years Experience</div>
            @endif
            <div><i class="bi bi-clock text-primary me-1"></i> {{ $doctor->available_time }}</div>
            @if($showDetails && $doctor->consultation_info)
                <div class="text-truncate"><i class="bi bi-clipboard2-check text-primary me-1"></i> {{ $doctor->consultation_info }}</div>
            @endif
        </div>
        <div class="mt-auto d-flex gap-2">
            <a href="{{ route('doctors.show', $doctor->slug) }}" class="btn btn-outline-primary btn-sm flex-grow-1 rounded-3">
                View Profile
            </a>
            <a href="{{ route('appointments.create', ['doctor_id' => $doctor->id]) }}" class="btn mc-btn-primary btn-sm flex-grow-1">
                Book Now
            </a>
        </div>
    </div>
</div>
