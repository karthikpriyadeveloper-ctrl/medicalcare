@extends('layouts.panel', ['panelRole' => 'nurse'])

@section('title', 'Injection, Tablets & Bill - ' . $visit->patient_name)
@section('page-title', 'Give Injection / Tablets & Generate Bill')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <span class="badge bg-primary me-1">Token #{{ $visit->token_number ?? '-' }}</span>
        <strong class="fs-5">{{ $visit->patient_name }}</strong>
        <span class="text-muted small ms-1">&bull; {{ $visit->patient_phone }} @if($visit->patient_age) &bull; {{ $visit->patient_age }}y {{ $visit->patient_gender }} @endif</span>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('nurse.dashboard') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Desk</a>
        <a href="{{ route('nurse.orders.print', $visit) }}" target="_blank" class="btn btn-outline-primary btn-sm"><i class="bi bi-printer me-1"></i> Print Bill &amp; Rx</a>
        <a href="{{ route('nurse.orders.whatsapp', $visit) }}" target="_blank" rel="noopener" class="btn btn-success btn-sm fw-semibold">
            <i class="bi bi-whatsapp me-1"></i> Send Bill on WhatsApp
        </a>
    </div>
</div>

@php
    $injections = $visit->prescriptions->filter(fn ($p) => $p->isInjection());
    $tablets = $visit->prescriptions->filter(fn ($p) => ! $p->isInjection());
@endphp

<div class="row g-4">
    <div class="col-lg-8">
        <!-- Doctor Summary & Instructions for Nurse -->
        <div class="mc-card p-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
                <div>
                    <div class="small text-muted">Consulted by</div>
                    <h5 class="mb-0 text-primary">{{ $visit->doctor?->name ?? 'Clinic Doctor' }}</h5>
                </div>
                <span class="badge {{ $visit->queue_status->badgeClass() }} px-3 py-2">{{ $visit->queue_status->label() }}</span>
            </div>

            <div class="d-flex flex-wrap gap-2 mb-3">
                @if($visit->weight_kg)<span class="badge bg-light text-dark border">Weight: {{ $visit->weight_kg }} kg</span>@endif
                @if($visit->blood_pressure)<span class="badge bg-light text-dark border">BP: {{ $visit->blood_pressure }}</span>@endif
                @if($visit->temperature)<span class="badge bg-light text-dark border">Temp: {{ $visit->temperature }} °F</span>@endif
                @if($visit->spo2)<span class="badge bg-light text-dark border">SpO2: {{ $visit->spo2 }}</span>@endif
            </div>

            @if($visit->diagnosis)
                <div class="mb-2"><strong>Diagnosis:</strong> {{ $visit->diagnosis }}</div>
            @endif
            @if($visit->nurse_instructions)
                <div class="alert alert-danger mb-0 py-2">
                    <i class="bi bi-megaphone-fill me-2"></i><strong>Doctor's Instruction to Nurse:</strong> {{ $visit->nurse_instructions }}
                </div>
            @endif
        </div>

        <form action="{{ route('nurse.orders.complete', $visit) }}" method="POST">
            @csrf
            @method('PUT')

            <!-- Injections Checklist -->
            @if($injections->isNotEmpty())
                <div class="mc-card p-4 mb-4 border-danger">
                    <h5 class="text-danger mb-3"><i class="bi bi-bandaid-fill me-2"></i>1. Injections / Procedures to Give</h5>
                    <div class="d-grid gap-2">
                        @foreach($injections as $inj)
                            <label class="border rounded-3 p-3 d-flex justify-content-between align-items-center bg-light">
                                <div class="d-flex align-items-center gap-3">
                                    <input type="checkbox" name="given_ids[]" value="{{ $inj->id }}" class="form-check-input mt-0" style="width: 22px; height: 22px;" @checked($inj->is_given || $visit->queue_status !== \App\Enums\VisitQueueStatus::Completed)>
                                    <div>
                                        <div class="fw-bold">{{ $inj->medicine_name }} <span class="badge bg-danger-subtle text-danger-emphasis">{{ $inj->medicine_type }}</span></div>
                                        <div class="small text-muted">{{ $inj->dosage }} &bull; {{ $inj->instructions ?: 'Administer at clinic' }}</div>
                                    </div>
                                </div>
                                <span class="fw-bold text-primary">₹{{ number_format((float) $inj->line_total, 2) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Ordered Tablets Checklist -->
            <div class="mc-card p-4 mb-4 border-primary">
                <h5 class="text-primary mb-3"><i class="bi bi-capsule me-2"></i>2. Ordered Tablets / Medicines to Give</h5>
                @if($tablets->isNotEmpty())
                    <div class="d-grid gap-2">
                        @foreach($tablets->values() as $idx => $tab)
                            <label class="border rounded-3 p-3 d-flex justify-content-between align-items-center bg-light">
                                <div class="d-flex align-items-center gap-3">
                                    <input type="checkbox" name="given_ids[]" value="{{ $tab->id }}" class="form-check-input mt-0" style="width: 22px; height: 22px;" @checked($tab->is_given || $visit->queue_status !== \App\Enums\VisitQueueStatus::Completed)>
                                    <div>
                                        <div class="fw-bold">
                                            <span class="badge bg-primary me-1">#{{ $idx + 1 }}</span>
                                            {{ $tab->medicine_name }}
                                        </div>
                                        <div class="small text-muted">
                                            <strong>{{ $tab->dosage }}</strong> &bull; {{ $tab->timing }} &bull; {{ $tab->duration }} &bull; Qty: {{ $tab->quantity }}
                                            @if($tab->instructions) &bull; {{ $tab->instructions }} @endif
                                        </div>
                                    </div>
                                </div>
                                <span class="fw-bold text-primary">₹{{ number_format((float) $tab->line_total, 2) }}</span>
                            </label>
                        @endforeach
                    </div>
                @else
                    <p class="small text-muted mb-0">No tablets prescribed for this visit.</p>
                @endif
            </div>

            <!-- Final Auto-Calculated Bill -->
            <div class="mc-card p-4 border-success">
                <h5 class="text-success mb-3"><i class="bi bi-receipt-cutoff me-2"></i>3. Final Clinic Bill Calculation</h5>
                <div class="row g-3 align-items-end">
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold">Doctor Fee (₹)</label>
                        <input type="number" step="0.01" min="0" name="consultation_fee" value="{{ old('consultation_fee', $visit->consultation_fee) }}" class="form-control nurse-bill-input" required>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold">Injection Fee (₹)</label>
                        <input type="number" step="0.01" min="0" name="injection_fee" value="{{ old('injection_fee', $visit->injection_fee) }}" class="form-control nurse-bill-input" required>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold">Tablet / Med Fee (₹)</label>
                        <input type="number" step="0.01" min="0" name="medicine_fee" value="{{ old('medicine_fee', $visit->medicine_fee) }}" class="form-control nurse-bill-input" required>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold">Other / Lab (₹)</label>
                        <input type="number" step="0.01" min="0" name="treatment_fee" value="{{ old('treatment_fee', $visit->treatment_fee) }}" class="form-control nurse-bill-input">
                    </div>

                    <div class="col-6 col-md-4">
                        <label class="form-label small fw-semibold">Payment Mode</label>
                        <select name="payment_mode" class="form-select">
                            <option value="cash" @selected(old('payment_mode', $visit->payment_mode) === 'cash')>Cash</option>
                            <option value="upi" @selected(old('payment_mode', $visit->payment_mode) === 'upi')>UPI / GPay / PhonePe</option>
                            <option value="card" @selected(old('payment_mode', $visit->payment_mode) === 'card')>Card</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label small fw-semibold">Payment Status</label>
                        <select name="payment_status" class="form-select">
                            <option value="paid" @selected(old('payment_status', $visit->payment_status ?: 'paid') === 'paid')>Paid</option>
                            <option value="unpaid" @selected(old('payment_status', $visit->payment_status) === 'unpaid')>Unpaid</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="p-2 rounded-3 bg-success text-white text-center">
                            <div class="small opacity-75">GRAND TOTAL BILL</div>
                            <div class="fs-4 fw-bold" id="nurseGrandTotal">₹{{ number_format((float) $visit->total_bill, 2) }}</div>
                        </div>
                    </div>

                    <div class="col-12 d-flex flex-wrap gap-2 mt-3">
                        <button type="submit" class="btn btn-success btn-lg flex-grow-1 fw-bold">
                            <i class="bi bi-check2-circle me-2"></i>Complete &amp; Generate Final Bill
                        </button>
                        @if($visit->queue_status === \App\Enums\VisitQueueStatus::Completed)
                            <a href="{{ route('nurse.orders.whatsapp', $visit) }}" target="_blank" rel="noopener" class="btn btn-outline-success btn-lg fw-bold">
                                <i class="bi bi-whatsapp me-1"></i> WhatsApp Bill
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Previous Patient History -->
    <div class="col-lg-4">
        <div class="mc-card p-4">
            <h5 class="mb-3"><i class="bi bi-clock-history text-primary me-2"></i>Patient Past Visits ({{ $previousVisits->count() }})</h5>
            @forelse($previousVisits as $prev)
                <div class="border rounded-3 p-3 mb-2 bg-light small">
                    <div class="fw-bold">{{ $prev->visit_date->format('d M Y') }} &bull; {{ $prev->diagnosis ?: 'Consultation' }}</div>
                    <div class="text-muted mb-1">Bill: ₹{{ number_format((float) $prev->total_bill, 2) }}</div>
                    @if($prev->prescriptions->isNotEmpty())
                        <ol class="ps-3 mb-0">
                            @foreach($prev->prescriptions as $prx)
                                <li>{{ $prx->medicine_name }} ({{ $prx->dosage }})</li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            @empty
                <p class="small text-muted mb-0">No earlier visits found.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const inputs = document.querySelectorAll('.nurse-bill-input');
    const display = document.getElementById('nurseGrandTotal');
    const recalc = () => {
        const sum = Array.from(inputs).reduce((a, el) => a + (parseFloat(el.value) || 0), 0);
        if (display) display.textContent = '₹' + sum.toFixed(2);
    };
    inputs.forEach((el) => el.addEventListener('input', recalc));
});
</script>
@endpush
