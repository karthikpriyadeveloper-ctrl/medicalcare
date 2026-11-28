@extends('layouts.dashboard')

@section('title', 'My Medical History & Tablets - Medicare Clinic')

@section('dashboard-content')
<div class="mc-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="bi bi-file-earmark-medical text-primary me-2"></i>My Clinic History &amp; Prescribed Tablets</h4>
            <p class="small text-muted mb-0">Complete timeline of your doctor visits, vitals, diagnoses, and ordered tablet schedules.</p>
        </div>
        <a href="{{ route('appointments.create') }}" class="btn mc-btn-primary btn-sm">
            <i class="bi bi-calendar2-plus me-1"></i> Book Next Visit
        </a>
    </div>

    @forelse($visits as $visit)
        <div class="border rounded-4 p-4 mb-4 bg-white shadow-sm">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 pb-3 mb-3 border-bottom">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <span class="badge bg-primary">{{ $visit->visit_date->format('d M Y') }}</span>
                        <span class="fw-bold">{{ $visit->service?->title ?? 'General Consultation' }}</span>
                        <span class="badge {{ $visit->queue_status->badgeClass() }}">{{ $visit->queue_status->label() }}</span>
                    </div>
                    <div class="small text-muted">
                        Visit #{{ $visit->visit_number }}
                        @if($visit->doctor) &bull; {{ $visit->doctor->name }} ({{ $visit->doctor->specialization }}) @endif
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('patient.history.print', $visit) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-printer me-1"></i> Print Rx &amp; Bill
                    </a>
                    <a href="{{ $visit->whatsappShareUrl($clinicSettings['clinic_name'] ?? null) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success">
                        <i class="bi bi-whatsapp me-1"></i> WhatsApp
                    </a>
                </div>
            </div>

            @if($visit->blood_pressure || $visit->temperature || $visit->pulse_rate || $visit->spo2 || $visit->weight_kg)
                <div class="d-flex flex-wrap gap-2 mb-3">
                    @if($visit->blood_pressure)<span class="badge bg-light text-dark border">BP: {{ $visit->blood_pressure }}</span>@endif
                    @if($visit->temperature)<span class="badge bg-light text-dark border">Temp: {{ $visit->temperature }} °F</span>@endif
                    @if($visit->pulse_rate)<span class="badge bg-light text-dark border">Pulse: {{ $visit->pulse_rate }}</span>@endif
                    @if($visit->spo2)<span class="badge bg-light text-dark border">SpO2: {{ $visit->spo2 }}</span>@endif
                    @if($visit->weight_kg)<span class="badge bg-light text-dark border">Weight: {{ $visit->weight_kg }} kg</span>@endif
                </div>
            @endif

            @if($visit->diagnosis || $visit->chief_complaint)
                <div class="small mb-3">
                    @if($visit->chief_complaint)
                        <div><strong>Symptoms:</strong> {{ $visit->chief_complaint }}</div>
                    @endif
                    @if($visit->diagnosis)
                        <div><strong>Diagnosis:</strong> <span class="text-dark fw-semibold">{{ $visit->diagnosis }}</span></div>
                    @endif
                </div>
            @endif

            @if($visit->prescriptions->isNotEmpty())
                <h6 class="fw-bold text-primary mb-2"><i class="bi bi-capsule me-1"></i> Prescribed Tablets / Medicines (In Order)</h6>
                <div class="table-responsive mb-3">
                    <table class="table table-sm table-bordered align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Medicine</th>
                                <th>Dosage</th>
                                <th>Timing</th>
                                <th>Duration</th>
                                <th class="text-center">Qty</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($visit->prescriptions as $rx)
                                <tr>
                                    <td class="fw-bold text-primary">{{ $rx->sort_order }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $rx->medicine_name }}</div>
                                        <div class="text-muted">{{ $rx->medicine_type }}@if($rx->instructions) &bull; {{ $rx->instructions }} @endif</div>
                                    </td>
                                    <td><span class="badge bg-primary-subtle text-primary-emphasis">{{ $rx->dosage }}</span></td>
                                    <td>{{ $rx->timing }}</td>
                                    <td>{{ $rx->duration }}</td>
                                    <td class="text-center">{{ $rx->quantity }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small pt-2 border-top">
                <div>
                    @if($visit->nurse)
                        <span class="badge bg-success-subtle text-success-emphasis me-1">Nurse: {{ $visit->nurse->name }}</span>
                    @endif
                    @if($visit->doctor_notes)
                        <span class="text-secondary"><i class="bi bi-info-circle text-primary me-1"></i>{{ $visit->doctor_notes }}</span>
                    @endif
                    @if($visit->follow_up_date)
                        <span class="badge bg-warning-subtle text-warning-emphasis ms-2">
                            <i class="bi bi-calendar-event me-1"></i>Follow-up: {{ $visit->follow_up_date->format('d M Y') }}
                        </span>
                    @endif
                </div>
                <div class="text-end">
                    <div class="small text-muted">
                        Doctor ₹{{ number_format((float) $visit->consultation_fee, 0) }}
                        @if((float) $visit->injection_fee > 0) + Inj ₹{{ number_format((float) $visit->injection_fee, 0) }} @endif
                        @if((float) $visit->medicine_fee > 0) + Tablets ₹{{ number_format((float) $visit->medicine_fee, 0) }} @endif
                    </div>
                    <div class="fw-bold text-success">
                        Total Bill: ₹{{ number_format((float) $visit->total_bill, 2) }} ({{ strtoupper($visit->payment_status) }})
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="text-center py-5">
            <i class="bi bi-file-earmark-medical fs-1 text-muted d-block mb-2"></i>
            <p class="text-muted mb-3">No clinic visit records or prescriptions found yet.</p>
            <a href="{{ route('appointments.create') }}" class="btn mc-btn-primary btn-sm">Book Your First Visit</a>
        </div>
    @endforelse
</div>
@endsection
