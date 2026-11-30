@extends('layouts.admin')

@section('title', 'Consultation & Prescription - ' . $visit->visit_number)
@section('page-title', 'Consultation & Tablet Prescription Pad')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <span class="badge bg-primary me-1">Token #{{ $visit->token_number ?? '-' }}</span>
        <span class="fw-bold">{{ $visit->patient_name }}</span>
        <span class="text-muted small ms-1">&bull; {{ $visit->patient_phone }} @if($visit->patient_age) &bull; {{ $visit->patient_age }}y {{ $visit->patient_gender }} @endif</span>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.queue.index', ['date' => $visit->visit_date->toDateString()]) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Queue
        </a>
        <a href="{{ route('admin.visits.print', $visit) }}" target="_blank" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-printer me-1"></i> Print Rx &amp; Bill
        </a>
        <a href="{{ $visit->whatsappShareUrl($clinicSettings['clinic_name'] ?? null) }}" target="_blank" rel="noopener" class="btn btn-success btn-sm">
            <i class="bi bi-whatsapp me-1"></i> Share on WhatsApp
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Main Consultation + Ordered Tablet Pad -->
    <div class="col-lg-8">
        <form action="{{ route('admin.visits.update', $visit) }}" method="POST" id="consultationForm">
            @csrf
            @method('PUT')

            <!-- Visit Details & Vitals -->
            <div class="mc-card p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0"><i class="bi bi-activity text-primary me-2"></i>Visit Info &amp; Vitals</h5>
                    <span class="small text-muted">{{ $visit->visit_number }} &bull; {{ $visit->visit_date->format('d M Y') }}</span>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Queue Status</label>
                        <select name="queue_status" class="form-select" required>
                            @foreach(\App\Enums\VisitQueueStatus::cases() as $st)
                                <option value="{{ $st->value }}" @selected(old('queue_status', $visit->queue_status->value) === $st->value)>{{ $st->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Treatment / Service</label>
                        <select name="service_id" class="form-select">
                            <option value="">General Consultation</option>
                            @foreach($services as $service)
                                <option value="{{ $service->id }}" @selected(old('service_id', $visit->service_id) == $service->id)>{{ $service->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Consulting Doctor</label>
                        <select name="doctor_id" class="form-select">
                            <option value="">Select Doctor</option>
                            @foreach($doctors as $doc)
                                <option value="{{ $doc->id }}" @selected(old('doctor_id', $visit->doctor_id) == $doc->id)>{{ $doc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold">BP (mmHg)</label>
                        <input type="text" name="blood_pressure" value="{{ old('blood_pressure', $visit->blood_pressure) }}" class="form-control form-control-sm" placeholder="120/80">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold">Temp (°F)</label>
                        <input type="text" name="temperature" value="{{ old('temperature', $visit->temperature) }}" class="form-control form-control-sm" placeholder="98.6">
                    </div>
                    <div class="col-4 col-md-2">
                        <label class="form-label small fw-semibold">Pulse</label>
                        <input type="text" name="pulse_rate" value="{{ old('pulse_rate', $visit->pulse_rate) }}" class="form-control form-control-sm" placeholder="76 bpm">
                    </div>
                    <div class="col-4 col-md-2">
                        <label class="form-label small fw-semibold">SpO2</label>
                        <input type="text" name="spo2" value="{{ old('spo2', $visit->spo2) }}" class="form-control form-control-sm" placeholder="98%">
                    </div>
                    <div class="col-4 col-md-3">
                        <label class="form-label small fw-semibold">Weight (kg)</label>
                        <input type="number" step="0.1" name="weight_kg" value="{{ old('weight_kg', $visit->weight_kg) }}" class="form-control form-control-sm" placeholder="65.0">
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Chief Complaint / Symptoms</label>
                        <textarea name="chief_complaint" rows="2" class="form-control" placeholder="Fever for 2 days, throat pain...">{{ old('chief_complaint', $visit->chief_complaint) }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Diagnosis</label>
                        <textarea name="diagnosis" rows="2" class="form-control" placeholder="Acute viral fever / URTI / Hypertension review...">{{ old('diagnosis', $visit->diagnosis) }}</textarea>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Doctor Advice / Notes</label>
                        <input type="text" name="doctor_notes" value="{{ old('doctor_notes', $visit->doctor_notes) }}" class="form-control" placeholder="Drink warm fluids, rest, check BP after 1 week...">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Follow-Up Date</label>
                        <input type="date" name="follow_up_date" value="{{ old('follow_up_date', $visit->follow_up_date?->format('Y-m-d')) }}" class="form-control">
                    </div>
                </div>
            </div>

            <!-- Ordered Tablet / Medicine Prescription Builder -->
            <div class="mc-card p-4 mb-4 border-primary">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h5 class="mb-0"><i class="bi bi-capsule text-primary me-2"></i>Ordered Tablet / Medicine Prescription</h5>
                        <div class="small text-muted">Tap quick-pick medicines or add rows below. Use ↑ / ↓ to keep tablets in exact order.</div>
                    </div>
                    <button type="button" id="addRxRowBtn" class="btn btn-sm mc-btn-primary">
                        <i class="bi bi-plus-lg me-1"></i> Add Tablet
                    </button>
                </div>

                <!-- Quick-Pick Dynamic Clinic Medicines (Loaded from Admin Medicine Management) -->
                <div class="d-flex flex-wrap gap-1 mb-3">
                    @php
                        $quickMeds = ($clinicMedicines ?? collect())->map(fn ($m) => [
                            'name' => trim($m->name . ($m->strength ? ' ' . $m->strength : '')),
                            'type' => $m->category,
                            'dosage' => $m->default_dosage ?: '1-0-1',
                            'timing' => $m->default_timing ?: 'After Food',
                            'duration' => $m->default_duration ?: '5 Days',
                            'qty' => 5,
                            'note' => $m->generic_name ?: '',
                        ])->values();
                    @endphp
                    @forelse($quickMeds as $qm)
                        <button type="button"
                                class="btn btn-outline-primary btn-sm rounded-pill quick-med-btn"
                                data-med='@json($qm)'>
                            + {{ $qm['name'] }}
                        </button>
                    @empty
                        <span class="small text-muted">No medicines in inventory yet. <a href="{{ route('pharmacy.inventory') }}">Add medicines in Admin Medicine Management</a> or click "Add Tablet".</span>
                    @endforelse
                </div>

                <div id="rxRowsContainer" class="d-grid gap-2">
                    @php
                        $existingRows = old('prescriptions', $visit->prescriptions->map(fn ($p) => [
                            'medicine_name' => $p->medicine_name,
                            'medicine_type' => $p->medicine_type,
                            'dosage' => $p->dosage,
                            'timing' => $p->timing,
                            'duration' => $p->duration,
                            'quantity' => $p->quantity,
                            'instructions' => $p->instructions,
                        ])->all());
                        if (empty($existingRows)) {
                            $existingRows = [['medicine_name' => '', 'medicine_type' => 'Tablet', 'dosage' => '1-0-1', 'timing' => 'After Food', 'duration' => '3 Days', 'quantity' => 6, 'instructions' => '']];
                        }
                    @endphp

                    @foreach($existingRows as $idx => $rx)
                        <div class="border rounded-3 p-3 bg-light rx-row">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-primary rx-order-badge">#{{ $idx + 1 }}</span>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rx-move-up" title="Move Up"><i class="bi bi-arrow-up"></i></button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary rx-move-down" title="Move Down"><i class="bi bi-arrow-down"></i></button>
                                    <button type="button" class="btn btn-sm btn-outline-danger rx-remove" title="Remove"><i class="bi bi-trash"></i></button>
                                </div>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-5">
                                    <input type="text" data-field="medicine_name" name="prescriptions[{{ $idx }}][medicine_name]" value="{{ $rx['medicine_name'] ?? '' }}" class="form-control form-control-sm" placeholder="Tablet / Medicine Name">
                                </div>
                                <div class="col-6 col-md-2">
                                    <select data-field="medicine_type" name="prescriptions[{{ $idx }}][medicine_type]" class="form-select form-select-sm">
                                        @foreach(['Tablet', 'Capsule', 'Syrup', 'Drops', 'Injection', 'Ointment', 'Powder'] as $type)
                                            <option value="{{ $type }}" @selected(($rx['medicine_type'] ?? 'Tablet') === $type)>{{ $type }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6 col-md-2">
                                    <input type="text" data-field="dosage" name="prescriptions[{{ $idx }}][dosage]" value="{{ $rx['dosage'] ?? '1-0-1' }}" class="form-control form-control-sm" placeholder="1-0-1">
                                </div>
                                <div class="col-6 col-md-3">
                                    <select data-field="timing" name="prescriptions[{{ $idx }}][timing]" class="form-select form-select-sm">
                                        @foreach(['After Food', 'Before Food', 'With Food', 'Bedtime', 'SOS / As Needed'] as $timing)
                                            <option value="{{ $timing }}" @selected(($rx['timing'] ?? 'After Food') === $timing)>{{ $timing }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6 col-md-3">
                                    <input type="text" data-field="duration" name="prescriptions[{{ $idx }}][duration]" value="{{ $rx['duration'] ?? '3 Days' }}" class="form-control form-control-sm" placeholder="5 Days">
                                </div>
                                <div class="col-4 col-md-2">
                                    <input type="number" min="1" data-field="quantity" name="prescriptions[{{ $idx }}][quantity]" value="{{ $rx['quantity'] ?? 6 }}" class="form-control form-control-sm" placeholder="Qty">
                                </div>
                                <div class="col-8 col-md-7">
                                    <input type="text" data-field="instructions" name="prescriptions[{{ $idx }}][instructions]" value="{{ $rx['instructions'] ?? '' }}" class="form-control form-control-sm" placeholder="Special instruction (e.g. Take with warm water)">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Simple Consultation + Medicine Bill -->
            <div class="mc-card p-4 mb-4">
                <h5 class="mb-3"><i class="bi bi-receipt text-success me-2"></i>Clinic Consultation &amp; Medicine Bill</h5>
                <div class="row g-3 align-items-end">
                    <div class="col-4 col-md-3">
                        <label class="form-label small fw-semibold">Consultation (₹)</label>
                        <input type="number" step="0.01" min="0" name="consultation_fee" id="bill_consultation" value="{{ old('consultation_fee', $visit->consultation_fee) }}" class="form-control bill-fee-input">
                    </div>
                    <div class="col-4 col-md-3">
                        <label class="form-label small fw-semibold">Treatment / Lab (₹)</label>
                        <input type="number" step="0.01" min="0" name="treatment_fee" id="bill_treatment" value="{{ old('treatment_fee', $visit->treatment_fee) }}" class="form-control bill-fee-input">
                    </div>
                    <div class="col-4 col-md-3">
                        <label class="form-label small fw-semibold">Medicine (₹)</label>
                        <input type="number" step="0.01" min="0" name="medicine_fee" id="bill_medicine" value="{{ old('medicine_fee', $visit->medicine_fee) }}" class="form-control bill-fee-input">
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="p-2 rounded-3 bg-success-subtle text-success-emphasis text-center">
                            <div class="small">Total Bill</div>
                            <div class="fs-5 fw-bold" id="bill_total_display">₹{{ number_format((float) $visit->total_bill, 2) }}</div>
                        </div>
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
                            <option value="paid" @selected(old('payment_status', $visit->payment_status) === 'paid')>Paid</option>
                            <option value="unpaid" @selected(old('payment_status', $visit->payment_status) === 'unpaid')>Unpaid / Pending</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <button type="submit" class="btn mc-btn-primary w-100 py-2">
                            <i class="bi bi-check2-circle me-1"></i> Save Visit &amp; Tablets
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Patient Previous Visit History Sidebar -->
    <div class="col-lg-4">
        <div class="mc-card p-4 sticky-lg-top" style="top: 84px;">
            <h5 class="mb-3"><i class="bi bi-clock-history text-primary me-2"></i>Previous Clinic History ({{ $previousVisits->count() }})</h5>
            @forelse($previousVisits as $prev)
                <div class="border rounded-3 p-3 mb-3 bg-light">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold small">{{ $prev->visit_date->format('d M Y') }}</span>
                        <a href="{{ route('admin.visits.show', $prev) }}" class="small text-decoration-none">{{ $prev->visit_number }}</a>
                    </div>
                    <div class="small text-primary fw-semibold mb-1">{{ $prev->service?->title ?? 'General Consultation' }}</div>
                    @if($prev->diagnosis)
                        <div class="small mb-2"><strong>Dx:</strong> {{ $prev->diagnosis }}</div>
                    @endif
                    @if($prev->blood_pressure || $prev->temperature)
                        <div class="small text-muted mb-2">
                            @if($prev->blood_pressure) BP: {{ $prev->blood_pressure }} @endif
                            @if($prev->temperature) &bull; Temp: {{ $prev->temperature }} @endif
                        </div>
                    @endif
                    @if($prev->prescriptions->isNotEmpty())
                        <ol class="small ps-3 mb-0">
                            @foreach($prev->prescriptions as $prx)
                                <li>
                                    <strong>{{ $prx->medicine_name }}</strong>
                                    <span class="text-muted">({{ $prx->dosage }}, {{ $prx->timing }}, {{ $prx->duration }})</span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            @empty
                <p class="small text-muted mb-0">This is the patient's first recorded visit at the clinic.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('rxRowsContainer');
    const addBtn = document.getElementById('addRxRowBtn');

    const reindexRows = () => {
        const rows = container.querySelectorAll('.rx-row');
        rows.forEach((row, idx) => {
            const badge = row.querySelector('.rx-order-badge');
            if (badge) badge.textContent = `#${idx + 1}`;
            row.querySelectorAll('[data-field]').forEach((el) => {
                el.name = `prescriptions[${idx}][${el.dataset.field}]`;
            });
        });
    };

    const createRow = (med = {}) => {
        const div = document.createElement('div');
        div.className = 'border rounded-3 p-3 bg-light rx-row';
        const types = ['Tablet', 'Capsule', 'Syrup', 'Drops', 'Injection', 'Ointment', 'Powder'];
        const timings = ['After Food', 'Before Food', 'With Food', 'Bedtime', 'SOS / As Needed'];

        div.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge bg-primary rx-order-badge">#1</span>
                <div class="d-flex gap-1">
                    <button type="button" class="btn btn-sm btn-outline-secondary rx-move-up" title="Move Up"><i class="bi bi-arrow-up"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-secondary rx-move-down" title="Move Down"><i class="bi bi-arrow-down"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-danger rx-remove" title="Remove"><i class="bi bi-trash"></i></button>
                </div>
            </div>
            <div class="row g-2">
                <div class="col-md-5">
                    <input type="text" data-field="medicine_name" class="form-control form-control-sm" placeholder="Tablet / Medicine Name">
                </div>
                <div class="col-6 col-md-2">
                    <select data-field="medicine_type" class="form-select form-select-sm">
                        ${types.map((t) => `<option value="${t}">${t}</option>`).join('')}
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <input type="text" data-field="dosage" class="form-control form-control-sm" placeholder="1-0-1">
                </div>
                <div class="col-6 col-md-3">
                    <select data-field="timing" class="form-select form-select-sm">
                        ${timings.map((t) => `<option value="${t}">${t}</option>`).join('')}
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <input type="text" data-field="duration" class="form-control form-control-sm" placeholder="5 Days">
                </div>
                <div class="col-4 col-md-2">
                    <input type="number" min="1" data-field="quantity" class="form-control form-control-sm" placeholder="Qty">
                </div>
                <div class="col-8 col-md-7">
                    <input type="text" data-field="instructions" class="form-control form-control-sm" placeholder="Special instruction">
                </div>
            </div>
        `;

        div.querySelector('[data-field="medicine_name"]').value = med.name || '';
        div.querySelector('[data-field="medicine_type"]').value = med.type || 'Tablet';
        div.querySelector('[data-field="dosage"]').value = med.dosage || '1-0-1';
        div.querySelector('[data-field="timing"]').value = med.timing || 'After Food';
        div.querySelector('[data-field="duration"]').value = med.duration || '3 Days';
        div.querySelector('[data-field="quantity"]').value = med.qty || 6;
        div.querySelector('[data-field="instructions"]').value = med.note || '';

        return div;
    };

    addBtn?.addEventListener('click', () => {
        container.appendChild(createRow());
        reindexRows();
    });

    document.querySelectorAll('.quick-med-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const med = JSON.parse(btn.dataset.med || '{}');
            const firstRow = container.querySelector('.rx-row');
            const firstInput = firstRow?.querySelector('[data-field="medicine_name"]');
            if (container.querySelectorAll('.rx-row').length === 1 && firstInput && firstInput.value.trim() === '') {
                firstRow.replaceWith(createRow(med));
            } else {
                container.appendChild(createRow(med));
            }
            reindexRows();
        });
    });

    container?.addEventListener('click', (e) => {
        const row = e.target.closest('.rx-row');
        if (!row) return;

        if (e.target.closest('.rx-remove')) {
            if (container.querySelectorAll('.rx-row').length > 1) {
                row.remove();
            } else {
                row.querySelector('[data-field="medicine_name"]').value = '';
                row.querySelector('[data-field="instructions"]').value = '';
            }
            reindexRows();
        } else if (e.target.closest('.rx-move-up') && row.previousElementSibling) {
            row.parentNode.insertBefore(row, row.previousElementSibling);
            reindexRows();
        } else if (e.target.closest('.rx-move-down') && row.nextElementSibling) {
            row.parentNode.insertBefore(row.nextElementSibling, row);
            reindexRows();
        }
    });

    // Live Bill Calculation
    const feeInputs = document.querySelectorAll('.bill-fee-input');
    const totalDisplay = document.getElementById('bill_total_display');
    const recalcBill = () => {
        const sum = Array.from(feeInputs).reduce((acc, el) => acc + (parseFloat(el.value) || 0), 0);
        if (totalDisplay) {
            totalDisplay.textContent = '₹' + sum.toFixed(2);
        }
    };
    feeInputs.forEach((el) => el.addEventListener('input', recalcBill));
});
</script>
@endpush
