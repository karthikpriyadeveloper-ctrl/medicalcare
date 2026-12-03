@props(['doctor'])

<div class="mc-card mc-card-hover h-100 d-flex flex-column overflow-hidden">
    <div class="position-relative">
        <img src="{{ $doctor->image_url }}"
             alt="{{ $doctor->name }}"
             loading="lazy"
             onerror="this.onerror=null;this.src='{{ asset('images/doctor-placeholder.svg') }}';"
             class="mc-doctor-img">
        @if($doctor->department)
            <span class="badge bg-white text-primary shadow-sm rounded-pill position-absolute top-0 start-0 m-3 px-3 py-1 fw-semibold">
                {{ $doctor->department->name }}
            </span>
        @endif
    </div>
    <div class="p-4 d-flex flex-column flex-grow-1">
        <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
            <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill px-3 py-1">
                {{ $doctor->specialization }}
            </span>
            @if((float) $doctor->consultation_fee > 0)
                <span class="small fw-bold text-primary">{{ $clinicSettings['currency_symbol'] ?? '₹' }}{{ number_format((float) $doctor->consultation_fee, 0) }}</span>
            @endif
        </div>
        <h5 class="mb-1">{{ $doctor->name }}</h5>
        <p class="small text-muted mb-2">{{ $doctor->qualification }}</p>
        <div class="small text-secondary d-grid gap-1 mb-3">
            <div><i class="bi bi-award text-primary me-1"></i> {{ $doctor->experience_years }} Years Experience</div>
            <div><i class="bi bi-clock text-primary me-1"></i> {{ $doctor->available_time }}</div>
            @if($doctor->consultation_info)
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
