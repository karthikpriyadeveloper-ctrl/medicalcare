@props(['title', 'value', 'icon' => 'bi-bar-chart', 'color' => 'primary', 'subtitle' => null])

<div class="mc-card p-3 p-md-4 h-100">
    <div class="d-flex justify-content-between align-items-start gap-2">
        <div class="min-w-0">
            <div class="small text-muted fw-semibold mb-1 text-truncate" title="{{ $title }}">{{ $title }}</div>
            <div class="fs-4 fs-md-3 fw-bold mc-stat-value">{{ $value }}</div>
            @if($subtitle)
                <div class="small text-muted mt-1">{{ $subtitle }}</div>
            @endif
        </div>
        <div class="mc-icon-box bg-{{ $color }}-subtle text-{{ $color }} flex-shrink-0">
            <i class="bi {{ $icon }}"></i>
        </div>
    </div>
</div>
