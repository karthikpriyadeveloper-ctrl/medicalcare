<!-- Global Top Progress Bar & Clinical Action Loading Overlay -->
<div id="mc-top-progress" class="mc-top-progress" aria-hidden="true">
    <div class="mc-top-progress-bar"></div>
</div>

<div id="mc-loading-overlay" class="mc-loading-overlay" role="status" aria-live="polite" aria-hidden="true">
    <div class="mc-loading-card">
        <div class="mc-spinner-wrap" aria-hidden="true">
            <div class="mc-spinner-ring"></div>
            <i class="bi bi-heart-pulse-fill mc-spinner-icon"></i>
        </div>
        <div id="mc-loading-title" class="mc-loading-title">Processing request...</div>
        <div id="mc-loading-subtitle" class="mc-loading-subtitle">Please wait while {{ $clinicSettings['clinic_name'] ?? 'Medicare Clinic' }} completes this action.</div>
    </div>
</div>
