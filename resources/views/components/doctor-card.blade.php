@props(['doctor'])

<div class="mc-card mc-card-hover h-100 d-flex flex-column">
    <img src="{{ $doctor->image_url }}"
         alt="{{ $doctor->name }}"
         loading="lazy"
         onerror="this.onerror=null;this.src='{{ asset('images/doctor-placeholder.svg') }}';"
         class="mc-doctor-img">
    <div class="p-4 d-flex flex-column flex-grow-1">
        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
            <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill px-3 py-1">
                {{ $doctor->specialization }}
            </span>
            <span class="small fw-bold text-success">₹{{ number_format((float) $doctor->consultation_fee, 0) }}</span>
        </div>
        <h5 class="mb-1">{{ $doctor->name }}</h5>
        <p class="small text-muted mb-2">{{ $doctor->qualification }}</p>
        <div class="small text-secondary mb-3">
            <div><i class="bi bi-award text-primary me-1"></i> {{ $doctor->experience_years }} Years Experience</div>
            <div><i class="bi bi-clock text-primary me-1"></i> {{ $doctor->available_time }}</div>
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
