@props([
    'size' => 'sm',
    'class' => '',
])

<div class="dropdown d-inline-block {{ $class }}" data-mc-theme-switcher>
    <button class="btn btn-outline-secondary btn-{{ $size }} rounded-3 d-inline-flex align-items-center gap-1 mc-theme-toggle-btn"
            type="button"
            data-bs-toggle="dropdown"
            aria-expanded="false"
            aria-label="Switch appearance mode"
            title="Appearance mode (Light / Dark / System)">
        <i class="bi bi-sun-fill" data-mc-theme-icon></i>
        <span class="d-none d-xxl-inline small fw-semibold" data-mc-theme-label>Theme</span>
    </button>
    <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 mt-2" style="min-width: 165px;">
        <li>
            <button type="button" class="dropdown-item d-flex align-items-center justify-content-between py-2" data-mc-set-theme="light">
                <span><i class="bi bi-sun-fill text-warning me-2"></i>Light Mode</span>
                <i class="bi bi-check-lg text-primary d-none" data-mc-check="light"></i>
            </button>
        </li>
        <li>
            <button type="button" class="dropdown-item d-flex align-items-center justify-content-between py-2" data-mc-set-theme="dark">
                <span><i class="bi bi-moon-stars-fill text-info me-2"></i>Dark Mode</span>
                <i class="bi bi-check-lg text-primary d-none" data-mc-check="dark"></i>
            </button>
        </li>
        <li>
            <button type="button" class="dropdown-item d-flex align-items-center justify-content-between py-2" data-mc-set-theme="system">
                <span><i class="bi bi-circle-half text-secondary me-2"></i>System Default</span>
                <i class="bi bi-check-lg text-primary d-none" data-mc-check="system"></i>
            </button>
        </li>
    </ul>
</div>
