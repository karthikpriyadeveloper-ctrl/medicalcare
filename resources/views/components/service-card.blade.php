@props(['service'])

<div class="mc-card mc-card-hover p-4 h-100 d-flex flex-column">
    <div class="d-flex justify-content-between align-items-start mb-3">
        <div class="mc-icon-box">
            <i class="bi {{ $service->icon ?: 'bi-heart-pulse' }}"></i>
        </div>
        @if($service->department)
            <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill">{{ $service->department }}</span>
        @endif
    </div>
    <h5 class="mb-2">{{ $service->title }}</h5>
    <p class="text-muted small mb-3 flex-grow-1">{{ $service->short_description }}</p>
    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
        <div class="small fw-semibold text-primary">
            @if($service->price)
                From ₹{{ number_format((float) $service->price, 0) }}
            @else
                Clinical Consultation
            @endif
        </div>
        <a href="{{ route('services.show', $service->slug) }}" class="btn btn-sm btn-outline-primary rounded-3">
            Learn More <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
</div>
