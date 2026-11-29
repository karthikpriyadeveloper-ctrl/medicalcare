@extends('layouts.panel', ['panelRole' => 'doctor'])

@section('title', 'Doctor Panel - Waiting Patients')
@section('page-title', 'Doctor Consultation Desk')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-4">
        <x-stat-card title="Waiting from Nurse" :value="$stats['waiting_now']" icon="bi-person-raised-hand" color="warning" />
    </div>
    <div class="col-4">
        <x-stat-card title="Sent to Nurse (Rx)" :value="$stats['with_nurse']" icon="bi-capsule" color="info" />
    </div>
    <div class="col-4">
        <x-stat-card title="Completed Today" :value="$stats['completed_today']" icon="bi-check2-circle" color="success" />
    </div>
</div>

<!-- Waiting Patients Sent by Nurse -->
<div class="mc-card p-4 mb-4 border-primary">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0 text-primary"><i class="bi bi-people-fill me-2"></i>Patients Waiting for Doctor (<span id="doctorWaitingCount">{{ $waitingPatients->count() }}</span>)</h5>
        <span class="badge bg-primary-subtle text-primary-emphasis">Live from Nurse Desk</span>
    </div>

    @forelse($waitingPatients as $visit)
        <div class="border rounded-4 p-3 mb-3 {{ $visit->queue_status === \App\Enums\VisitQueueStatus::InConsultation ? 'border-info bg-info bg-opacity-10' : 'bg-white' }}">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-primary text-white text-center px-3 py-2" style="min-width: 64px;">
                        <div class="small lh-1 opacity-75">TOKEN</div>
                        <div class="fs-4 fw-bold lh-1 mt-1">#{{ $visit->token_number ?? '-' }}</div>
                    </div>
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <strong class="fs-5">{{ $visit->patient_name }}</strong>
                            <span class="badge {{ $visit->queue_status->badgeClass() }}">{{ $visit->queue_status->label() }}</span>
                        </div>
                        <div class="small text-muted">
                            @if($visit->patient_age) {{ $visit->patient_age }}y {{ $visit->patient_gender }} &bull; @endif
                            {{ $visit->patient_phone }}
                            @if($visit->nurse) &bull; Checked by {{ $visit->nurse->name }} @endif
                        </div>
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            @if($visit->weight_kg)<span class="badge bg-light text-dark border"><i class="bi bi-speedometer2 text-primary me-1"></i>Weight: {{ $visit->weight_kg }} kg</span>@endif
                            @if($visit->blood_pressure)<span class="badge bg-light text-dark border"><i class="bi bi-heart-pulse text-danger me-1"></i>BP: {{ $visit->blood_pressure }}</span>@endif
                            @if($visit->temperature)<span class="badge bg-light text-dark border">Temp: {{ $visit->temperature }} °F</span>@endif
                            @if($visit->spo2)<span class="badge bg-light text-dark border">SpO2: {{ $visit->spo2 }}</span>@endif
                        </div>
                        @if($visit->chief_complaint)
                            <div class="small text-dark mt-2"><strong>Problem:</strong> {{ $visit->chief_complaint }}</div>
                        @endif
                    </div>
                </div>

                <a href="{{ route('doctor.consult', $visit) }}" class="btn mc-btn-primary btn-lg px-4">
                    <i class="bi bi-clipboard2-heart me-2"></i>Call &amp; Consult
                </a>
            </div>
        </div>
    @empty
        <div class="text-center py-5 text-muted">
            <i class="bi bi-check-circle fs-1 text-success d-block mb-2"></i>
            <h6>No patients waiting right now.</h6>
            <p class="small mb-0">When the Nurse checks a patient's Weight &amp; BP and clicks "Send to Doctor", they appear here automatically.</p>
        </div>
    @endforelse
</div>

<!-- Consulted Today -->
<div class="mc-card p-4">
    <h5 class="mb-3"><i class="bi bi-check2-all text-success me-2"></i>Consulted Today ({{ $sentToNurse->count() }})</h5>
    @forelse($sentToNurse as $visit)
        <div class="border-bottom py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <span class="badge bg-light text-dark border me-1">#{{ $visit->token_number ?? '-' }}</span>
                <strong>{{ $visit->patient_name }}</strong>
                <span class="small text-muted ms-1">&bull; {{ $visit->diagnosis ?: 'Consulted' }} ({{ $visit->prescriptions->count() }} item(s))</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge {{ $visit->queue_status->badgeClass() }}">{{ $visit->queue_status->label() }}</span>
                <a href="{{ route('doctor.consult', $visit) }}" class="btn btn-sm btn-outline-primary">Edit Rx</a>
                <a href="{{ route('doctor.visits.print', $visit) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i></a>
            </div>
        </div>
    @empty
        <p class="small text-muted mb-0">No completed consultations today yet.</p>
    @endforelse
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const pollUrl = "{{ route('doctor.queue.poll') }}";
    const sidebarBadge = document.getElementById('doctorSidebarBadge');
    let lastCount = {{ $waitingPatients->count() }};

    const setBadge = (c) => {
        if (!sidebarBadge) return;
        sidebarBadge.textContent = c;
        sidebarBadge.classList.toggle('d-none', c <= 0);
    };
    setBadge(lastCount);

    setInterval(async () => {
        if (document.hidden) return;
        try {
            const res = await fetch(pollUrl, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            setBadge(data.count || 0);
            if ((data.count || 0) !== lastCount) {
                window.location.reload();
            }
        } catch (e) {}
    }, 8000);
});
</script>
@endpush
