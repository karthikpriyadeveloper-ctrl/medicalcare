<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Prescription &amp; Bill #{{ $visit->visit_number }} - {{ $clinicSettings['clinic_name'] ?? 'Medicare Family Clinic' }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f6f9fc; color: #1e293b; }
        .rx-sheet { max-width: 820px; margin: 1.5rem auto; background: #fff; border: 1px solid #dce6f2; border-radius: 1rem; padding: 2rem; }
        .rx-symbol { font-size: 2rem; font-weight: 800; color: #0b63ce; line-height: 1; }
        @media print {
            body { background: #fff; }
            .rx-sheet { margin: 0; border: none; border-radius: 0; padding: 0; box-shadow: none !important; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
@php
    $injections = $visit->prescriptions->filter(fn ($p) => $p->isInjection());
    $tablets = $visit->prescriptions->filter(fn ($p) => ! $p->isInjection());
    $backUrl = match (true) {
        auth()->user()?->isNurse() => route('nurse.orders.show', $visit),
        auth()->user()?->isDoctor() => route('doctor.consult', $visit),
        auth()->user()?->isAdmin() => route('admin.visits.show', $visit),
        default => route('patient.history'),
    };
@endphp
<div class="container py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print" style="max-width: 820px; margin: 0 auto;">
        <a href="{{ $backUrl }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
        <div class="d-flex gap-2">
            <a href="{{ $visit->whatsappShareUrl($clinicSettings['clinic_name'] ?? null) }}" target="_blank" rel="noopener" class="btn btn-success btn-sm">
                <i class="bi bi-whatsapp me-1"></i> Send Bill &amp; Rx on WhatsApp
            </a>
            <button type="button" onclick="window.print()" class="btn btn-primary btn-sm">
                <i class="bi bi-printer me-1"></i> Print / Save PDF
            </button>
        </div>
    </div>

    <div class="rx-sheet shadow-sm">
        <!-- Clinic Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 border-bottom pb-3 mb-3">
            <div class="d-flex align-items-start gap-3">
                @if(! empty($clinicSettings['clinic_logo']))
                    <img src="{{ $clinicSettings['clinic_logo'] }}" alt="{{ $clinicSettings['clinic_name'] ?? 'Clinic' }} Logo" style="width: 56px; height: 56px; object-fit: contain;" class="rounded-3 border p-1 bg-white">
                @endif
                <div>
                    <h3 class="fw-bold text-primary mb-1">{{ $clinicSettings['clinic_name'] ?? 'Medicare Family Clinic' }}</h3>
                    <div class="small text-muted">{{ $clinicSettings['clinic_address'] ?? '120 Healthcare Avenue, Indiranagar, Bengaluru' }}</div>
                    <div class="small text-muted">{{ $clinicSettings['clinic_phone'] ?? '+91 80 4123 8900' }} &bull; {{ $clinicSettings['clinic_hours'] ?? 'Mon - Sat: 08:00 AM - 09:00 PM' }}</div>
                </div>
            </div>
            <div class="text-md-end small">
                @if($visit->doctor)
                    <div class="fw-bold fs-6">{{ $visit->doctor->name }}</div>
                    <div class="text-muted">{{ $visit->doctor->qualification }}</div>
                    <div class="text-primary">{{ $visit->doctor->specialization }}</div>
                @endif
                @if($visit->nurse)
                    <div class="text-success mt-1">Nurse: {{ $visit->nurse->name }}</div>
                @endif
            </div>
        </div>

        <!-- Patient Info -->
        <div class="row g-2 bg-light border rounded-3 p-3 mb-3 small">
            <div class="col-sm-6">
                <div><strong>Patient:</strong> {{ $visit->patient_name }} @if($visit->patient_age) ({{ $visit->patient_age }}y / {{ $visit->patient_gender ?? '-' }}) @endif</div>
                <div><strong>Phone:</strong> {{ $visit->patient_phone }}</div>
            </div>
            <div class="col-sm-6 text-sm-end">
                <div><strong>Visit #:</strong> {{ $visit->visit_number }} @if($visit->token_number) (Token #{{ $visit->token_number }}) @endif</div>
                <div><strong>Date:</strong> {{ $visit->visit_date->format('d M Y') }}</div>
                @if($visit->follow_up_date)
                    <div class="text-danger fw-bold">Follow-Up: {{ $visit->follow_up_date->format('d M Y') }}</div>
                @endif
            </div>
        </div>

        <!-- Vitals -->
        @if($visit->weight_kg || $visit->blood_pressure || $visit->temperature || $visit->pulse_rate || $visit->spo2)
            <div class="d-flex flex-wrap gap-3 small mb-3 pb-2 border-bottom">
                @if($visit->weight_kg)<span><strong>Weight:</strong> {{ $visit->weight_kg }} kg</span>@endif
                @if($visit->blood_pressure)<span><strong>BP:</strong> {{ $visit->blood_pressure }}</span>@endif
                @if($visit->temperature)<span><strong>Temp:</strong> {{ $visit->temperature }} °F</span>@endif
                @if($visit->pulse_rate)<span><strong>Pulse:</strong> {{ $visit->pulse_rate }}</span>@endif
                @if($visit->spo2)<span><strong>SpO2:</strong> {{ $visit->spo2 }}</span>@endif
            </div>
        @endif

        @if($visit->chief_complaint || $visit->diagnosis)
            <div class="mb-3 small">
                @if($visit->chief_complaint)<div><strong>Symptoms:</strong> {{ $visit->chief_complaint }}</div>@endif
                @if($visit->diagnosis)<div><strong>Diagnosis:</strong> {{ $visit->diagnosis }}</div>@endif
            </div>
        @endif

        @if($injections->isNotEmpty())
            <h6 class="fw-bold text-danger mb-2">Injections / Clinic Procedures</h6>
            <div class="table-responsive mb-3">
                <table class="table table-sm table-bordered align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Injection / Procedure</th>
                            <th>Dose / Note</th>
                            <th class="text-end">Fee</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($injections->values() as $i => $inj)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td class="fw-semibold">{{ $inj->medicine_name }}</td>
                                <td>{{ $inj->dosage }}@if($inj->instructions) — {{ $inj->instructions }} @endif</td>
                                <td class="text-end">₹{{ number_format((float) $inj->line_total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <!-- Ordered Tablets -->
        <div class="d-flex align-items-center gap-2 mb-2">
            <span class="rx-symbol">℞</span>
            <h6 class="mb-0 fw-bold">Prescribed Tablets &amp; Medicines (In Order)</h6>
        </div>
        @if($tablets->isNotEmpty())
            <div class="table-responsive mb-3">
                <table class="table table-sm table-bordered align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 38px;">#</th>
                            <th>Tablet / Medicine</th>
                            <th>Dosage</th>
                            <th>Timing</th>
                            <th>Duration</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tablets->values() as $idx => $rx)
                            <tr>
                                <td class="fw-bold text-primary">{{ $idx + 1 }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $rx->medicine_name }}</div>
                                    @if($rx->instructions)<div class="text-muted">{{ $rx->instructions }}</div>@endif
                                </td>
                                <td class="fw-bold">{{ $rx->dosage }}</td>
                                <td>{{ $rx->timing }}</td>
                                <td>{{ $rx->duration }}</td>
                                <td class="text-center">{{ $rx->quantity }}</td>
                                <td class="text-end">₹{{ number_format((float) $rx->line_total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="small text-muted mb-3">No tablets prescribed.</p>
        @endif

        @if($visit->doctor_notes)
            <div class="alert alert-light border small mb-3 py-2">
                <strong>Doctor Advice:</strong> {{ $visit->doctor_notes }}
            </div>
        @endif

        <!-- Itemized Clinic Bill -->
        <div class="row g-3 border-top pt-3 align-items-end">
            <div class="col-sm-6 small">
                <div class="fw-bold mb-1">Clinic Bill Breakdown</div>
                <table class="table table-sm table-borderless mb-0">
                    <tr><td class="ps-0 text-muted">Doctor Consultation Fee</td><td class="text-end">₹{{ number_format((float) $visit->consultation_fee, 2) }}</td></tr>
                    <tr><td class="ps-0 text-muted">Injection / Procedure Fee</td><td class="text-end">₹{{ number_format((float) $visit->injection_fee, 2) }}</td></tr>
                    <tr><td class="ps-0 text-muted">Tablet / Medicine Fee</td><td class="text-end">₹{{ number_format((float) $visit->medicine_fee, 2) }}</td></tr>
                    @if((float) $visit->treatment_fee > 0)
                        <tr><td class="ps-0 text-muted">Other / Lab Fee</td><td class="text-end">₹{{ number_format((float) $visit->treatment_fee, 2) }}</td></tr>
                    @endif
                    <tr class="border-top fw-bold fs-6 text-primary">
                        <td class="ps-0 pt-2">Grand Total</td>
                        <td class="text-end pt-2">₹{{ number_format((float) $visit->total_bill, 2) }}</td>
                    </tr>
                </table>
                <div class="mt-1">
                    <span class="badge {{ $visit->payment_status === 'paid' ? 'bg-success' : 'bg-warning text-dark' }}">
                        {{ strtoupper($visit->payment_status) }} ({{ strtoupper($visit->payment_mode) }})
                    </span>
                </div>
            </div>
            <div class="col-sm-6 text-sm-end small">
                <div class="mt-4 pt-3 border-top d-inline-block px-4">
                    <strong>{{ $visit->doctor?->name ?? 'Clinic Doctor' }}</strong><br>
                    <span class="text-muted">Authorized Signature</span>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
