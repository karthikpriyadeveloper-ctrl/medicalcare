@props(['service'])

<div class="mc-card mc-card-hover h-100 d-flex flex-column overflow-hidden">
    @if($service->image)
        <img src="{{ $service->image_url }}"
             alt="{{ $service->title }}"
             loading="lazy"
             onerror="this.onerror=null;this.src='{{ asset('images/service-placeholder.svg') }}';"
             style="width: 100%; height: 185px; object-fit: cover;">
    @endif
    <div class="p-4 d-flex flex-column flex-grow-1">
        <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
            <div class="mc-icon-box"><i class="bi {{ $service->icon ?: 'bi-heart-pulse' }}"></i></div>
            @if($service->department)
                <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill px-3 py-1">{{ $service->department }}</span>
            @endif
        </div>
        <h5 class="mb-2">{{ $service->title }}</h5>
        <p class="small text-muted mb-3 flex-grow-1">{{ $service->short_description }}</p>
        <div class="d-flex justify-content-between align-items-center small text-secondary pt-3 border-top">
            <span>
                @if($service->duration)
                    <i class="bi bi-clock text-primary me-1"></i>{{ $service->duration }}
                @elseif($service->price !== null)
                    <strong class="text-primary">{{ $clinicSettings['currency_symbol'] ?? '₹' }}{{ number_format((float) $service->price, 0) }}</strong>
                @else
                    Outpatient Care
                @endif
            </span>
            <a href="{{ route('services.show', $service->slug) }}" class="fw-semibold text-primary text-decoration-none">
                Learn More <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    </div>
</div>
