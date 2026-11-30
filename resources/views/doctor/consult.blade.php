@extends('layouts.panel', ['panelRole' => 'doctor'])

@section('title', 'Consult ' . $visit->patient_name . ' - Doctor Panel')
@section('page-title', 'Consult Patient & Send to Nurse')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <span class="badge bg-primary me-1">Token #{{ $visit->token_number ?? '-' }}</span>
        <strong class="fs-5">{{ $visit->patient_name }}</strong>
        <span class="text-muted small ms-1">
            @if($visit->patient_age) {{ $visit->patient_age }}y {{ $visit->patient_gender }} &bull; @endif
            {{ $visit->patient_phone }}
        </span>
    </div>
    <a href="{{ route('doctor.dashboard') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Back to Waiting List
    </a>
</div>

<!-- Nurse Vitals Summary Bar -->
<div class="mc-card p-3 mb-4 bg-primary bg-opacity-10 border-primary">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-3 small">
            <span class="fw-bold text-primary"><i class="bi bi-heart-pulse-fill me-1"></i>Nurse Vitals:</span>
            <span><strong>Weight:</strong> {{ $visit->weight_kg ? $visit->weight_kg . ' kg' : '-' }}</span>
            <span><strong>BP:</strong> {{ $visit->blood_pressure ?: '-' }}</span>
            <span><strong>Temp:</strong> {{ $visit->temperature ? $visit->temperature . ' °F' : '-' }}</span>
            <span><strong>Pulse:</strong> {{ $visit->pulse_rate ?: '-' }}</span>
            <span><strong>SpO2:</strong> {{ $visit->spo2 ?: '-' }}</span>
        </div>
        @if($visit->nurse)
            <span class="badge bg-white text-dark border">Checked by {{ $visit->nurse->name }}</span>
        @endif
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <form action="{{ route('doctor.consult.save', $visit) }}" method="POST">
            @csrf
            @method('PUT')

            <!-- 1. Diagnosis -->
            <div class="mc-card p-4 mb-4">
                <h5 class="mb-3"><i class="bi bi-clipboard2-pulse text-primary me-2"></i>1. Consultation &amp; Diagnosis</h5>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Patient Symptoms</label>
                        <input type="text" name="chief_complaint" value="{{ old('chief_complaint', $visit->chief_complaint) }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Treatment / Category</label>
                        <select name="service_id" class="form-select">
                            <option value="">General Consultation</option>
                            @foreach($services as $service)
                                <option value="{{ $service->id }}" @selected(old('service_id', $visit->service_id) == $service->id)>{{ $service->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Diagnosis <span class="text-danger">*</span></label>
                        <input type="text" name="diagnosis" value="{{ old('diagnosis', $visit->diagnosis) }}" class="form-control @error('diagnosis') is-invalid @enderror" placeholder="e.g. Viral Fever, Throat Infection, High BP, Body Pain..." required>
                        @error('diagnosis') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Advice to Patient</label>
                        <input type="text" name="doctor_notes" value="{{ old('doctor_notes', $visit->doctor_notes) }}" class="form-control" placeholder="Drink warm water, take rest, avoid oily food...">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Next Follow-Up Date</label>
                        <input type="date" name="follow_up_date" value="{{ old('follow_up_date', $visit->follow_up_date?->format('Y-m-d')) }}" class="form-control">
                    </div>
                </div>
            </div>

            <!-- 2. Injections & Ordered Tablets -->
            <div class="mc-card p-4 mb-4 border-primary">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h5 class="mb-0"><i class="bi bi-capsule text-primary me-2"></i>2. Injections &amp; Ordered Tablets</h5>
                        <div class="small text-muted">Tap any Injection or Tablet below — prices auto-calculate for Nurse billing!</div>
                    </div>
                    <button type="button" id="docAddRowBtn" class="btn btn-sm btn-outline-primary">+ Custom Item</button>
                </div>

                @php
                    $quickInjections = ($clinicMedicines ?? collect())
                        ->filter(fn ($m) => $m->isInjectionOrProcedure())
                        ->map(fn ($m) => [
                            'name' => trim($m->name . ($m->strength ? ' ' . $m->strength : '')),
                            'type' => $m->category,
                            'dosage' => $m->default_dosage ?: '1 Dose',
                            'timing' => $m->default_timing ?: 'At Clinic',
                            'duration' => $m->default_duration ?: 'Stat',
                            'qty' => 1,
                            'price' => (float) $m->unit_price,
                            'note' => $m->generic_name ?: '',
                        ])->values();

                    $quickTablets = ($clinicMedicines ?? collect())
                        ->reject(fn ($m) => $m->isInjectionOrProcedure())
                        ->map(fn ($m) => [
                            'name' => trim($m->name . ($m->strength ? ' ' . $m->strength : '')),
                            'type' => $m->category,
                            'dosage' => $m->default_dosage ?: '1-0-1',
                            'timing' => $m->default_timing ?: 'After Food',
                            'duration' => $m->default_duration ?: '3 Days',
                            'qty' => 6,
                            'price' => (float) $m->unit_price,
                            'note' => $m->generic_name ?: '',
                        ])->values();
                @endphp

                <div class="mb-2">
                    <div class="small fw-bold text-danger mb-1">Quick-Pick Injections / Clinic Procedures (From Inventory):</div>
                    <div class="d-flex flex-wrap gap-1">
                        @forelse($quickInjections as $qi)
                            <button type="button" class="btn btn-outline-danger btn-sm rounded-pill doc-quick-btn" data-med='@json($qi)'>
                                + {{ $qi['name'] }} (₹{{ $qi['price'] }})
                            </button>
                        @empty
                            <span class="small text-muted">No injections added in Pharmacy Inventory yet.</span>
                        @endforelse
                    </div>
                </div>

                <div class="mb-3">
                    <div class="small fw-bold text-primary mb-1">Quick-Pick Tablets / Medicines (From Inventory):</div>
                    <div class="d-flex flex-wrap gap-1">
                        @forelse($quickTablets as $qt)
                            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill doc-quick-btn" data-med='@json($qt)'>
                                + {{ $qt['name'] }}
                            </button>
                        @empty
                            <span class="small text-muted">No tablets/medicines added yet — add them from Admin → Medicine Management or use "+ Custom Item".</span>
                        @endforelse
                    </div>
                </div>

                <div id="docRxContainer" class="d-grid gap-2">
                    @php
                        $rows = old('prescriptions', $visit->prescriptions->map(fn ($p) => [
                            'medicine_name' => $p->medicine_name,
                            'medicine_type' => $p->medicine_type,
                            'dosage' => $p->dosage,
                            'timing' => $p->timing,
                            'duration' => $p->duration,
                            'quantity' => $p->quantity,
                            'unit_price' => (float) $p->unit_price,
                            'instructions' => $p->instructions,
                        ])->all());
                    @endphp
                    @foreach($rows as $idx => $rx)
                        <div class="border rounded-3 p-3 bg-light doc-rx-row">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-primary doc-rx-num">#{{ $idx + 1 }}</span>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary doc-up"><i class="bi bi-arrow-up"></i></button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary doc-down"><i class="bi bi-arrow-down"></i></button>
                                    <button type="button" class="btn btn-sm btn-outline-danger doc-del"><i class="bi bi-trash"></i></button>
                                </div>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-4"><input type="text" data-field="medicine_name" name="prescriptions[{{ $idx }}][medicine_name]" value="{{ $rx['medicine_name'] }}" class="form-control form-control-sm" placeholder="Injection or Tablet Name"></div>
                                <div class="col-6 col-md-2">
                                    <select data-field="medicine_type" name="prescriptions[{{ $idx }}][medicine_type]" class="form-select form-select-sm doc-price-trigger">
                                        @foreach(['Tablet', 'Injection', 'Capsule', 'Syrup', 'Nebulization', 'Dressing', 'Powder', 'Drops'] as $t)
                                            <option value="{{ $t }}" @selected(($rx['medicine_type'] ?? 'Tablet') === $t)>{{ $t }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6 col-md-2"><input type="text" data-field="dosage" name="prescriptions[{{ $idx }}][dosage]" value="{{ $rx['dosage'] ?? '1-0-1' }}" class="form-control form-control-sm" placeholder="1-0-1"></div>
                                <div class="col-6 col-md-2">
                                    <select data-field="timing" name="prescriptions[{{ $idx }}][timing]" class="form-select form-select-sm">
                                        @foreach(['After Food', 'Before Food', 'At Clinic', 'Bedtime', 'SOS / As Needed'] as $tm)
                                            <option value="{{ $tm }}" @selected(($rx['timing'] ?? 'After Food') === $tm)>{{ $tm }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6 col-md-2"><input type="text" data-field="duration" name="prescriptions[{{ $idx }}][duration]" value="{{ $rx['duration'] ?? '3 Days' }}" class="form-control form-control-sm" placeholder="3 Days"></div>
                                <div class="col-4 col-md-2"><input type="number" min="1" data-field="quantity" name="prescriptions[{{ $idx }}][quantity]" value="{{ $rx['quantity'] ?? 1 }}" class="form-control form-control-sm doc-price-trigger" placeholder="Qty"></div>
                                <div class="col-4 col-md-2"><input type="number" step="0.01" min="0" data-field="unit_price" name="prescriptions[{{ $idx }}][unit_price]" value="{{ $rx['unit_price'] ?? 0 }}" class="form-control form-control-sm doc-price-trigger" placeholder="Price ₹"></div>
                                <div class="col-4 col-md-8"><input type="text" data-field="instructions" name="prescriptions[{{ $idx }}][instructions]" value="{{ $rx['instructions'] ?? '' }}" class="form-control form-control-sm" placeholder="Note for patient/nurse"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- 3. Instruction to Nurse & Fees -> Send to Nurse -->
            <div class="mc-card p-4 border-success">
                <h5 class="text-success mb-3"><i class="bi bi-send-check-fill me-2"></i>3. Send Order to Nurse</h5>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Message / Instruction to Nurse</label>
                    <input type="text" name="nurse_instructions" value="{{ old('nurse_instructions', $visit->nurse_instructions) }}" class="form-control" placeholder="e.g. Give Paracetamol IM injection now, dispense 3 tablets and explain dosage.">
                </div>

                <div class="row g-2 align-items-end mb-3">
                    <div class="col-6 col-sm-4 col-md-3">
                        <label class="form-label small fw-semibold">Doctor Fee (₹)</label>
                        <input type="number" step="0.01" min="0" name="consultation_fee" id="docFee" value="{{ old('consultation_fee', $visit->consultation_fee ?: 300) }}" class="form-control doc-fee-box" required>
                    </div>
                    <div class="col-6 col-sm-4 col-md-3">
                        <label class="form-label small fw-semibold">Injection Fee (₹)</label>
                        <input type="number" step="0.01" min="0" name="injection_fee" id="injFee" value="{{ old('injection_fee', $visit->injection_fee) }}" class="form-control doc-fee-box">
                    </div>
                    <div class="col-12 col-sm-4 col-md-3">
                        <label class="form-label small fw-semibold">Tablet Fee (₹)</label>
                        <input type="number" step="0.01" min="0" name="medicine_fee" id="medFee" value="{{ old('medicine_fee', $visit->medicine_fee) }}" class="form-control doc-fee-box">
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="p-2 rounded-3 bg-success-subtle text-success-emphasis text-center">
                            <div class="small">Estimated Bill</div>
                            <div class="fs-5 fw-bold" id="docEstTotal">₹{{ number_format((float) $visit->total_bill, 2) }}</div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-success btn-lg w-100 fw-bold">
                    <i class="bi bi-bell-fill me-2"></i>Send to Nurse (Notify for Injection, Tablets &amp; Bill)
                </button>
            </div>
        </form>
    </div>

    <!-- Previous Clinic History -->
    <div class="col-lg-4">
        <div class="mc-card p-4 sticky-lg-top" style="top: 84px;">
            <h5 class="mb-3"><i class="bi bi-clock-history text-primary me-2"></i>Patient History ({{ $previousVisits->count() }})</h5>
            @forelse($previousVisits as $prev)
                <div class="border rounded-3 p-3 mb-3 bg-light small">
                    <div class="fw-bold">{{ $prev->visit_date->format('d M Y') }} &bull; {{ $prev->diagnosis ?: 'Consultation' }}</div>
                    <div class="text-muted mb-1">
                        @if($prev->weight_kg) Wt: {{ $prev->weight_kg }}kg @endif
                        @if($prev->blood_pressure) &bull; BP: {{ $prev->blood_pressure }} @endif
                    </div>
                    @if($prev->prescriptions->isNotEmpty())
                        <ol class="ps-3 mb-0">
                            @foreach($prev->prescriptions as $prx)
                                <li><strong>{{ $prx->medicine_name }}</strong> ({{ $prx->dosage }}, {{ $prx->duration }})</li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            @empty
                <p class="small text-muted mb-0">First recorded visit for this patient.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('docRxContainer');
    const addBtn = document.getElementById('docAddRowBtn');
    const docFee = document.getElementById('docFee');
    const injFee = document.getElementById('injFee');
    const medFee = document.getElementById('medFee');
    const estTotal = document.getElementById('docEstTotal');

    const isInjType = (t) => ['injection', 'nebulization', 'dressing', 'drip'].includes((t || '').toLowerCase());

    const recalcFromRows = () => {
        let injSum = 0;
        let tabSum = 0;
        container.querySelectorAll('.doc-rx-row').forEach((row) => {
            const name = row.querySelector('[data-field="medicine_name"]')?.value?.trim();
            if (!name) return;
            const type = row.querySelector('[data-field="medicine_type"]')?.value || 'Tablet';
            const qty = parseFloat(row.querySelector('[data-field="quantity"]')?.value) || 1;
            const price = parseFloat(row.querySelector('[data-field="unit_price"]')?.value) || 0;
            if (isInjType(type)) {
                injSum += qty * price;
            } else {
                tabSum += qty * price;
            }
        });
        if (injFee) injFee.value = injSum.toFixed(2);
        if (medFee) medFee.value = tabSum.toFixed(2);
        updateTotal();
    };

    const updateTotal = () => {
        const total = (parseFloat(docFee?.value) || 0) + (parseFloat(injFee?.value) || 0) + (parseFloat(medFee?.value) || 0);
        if (estTotal) estTotal.textContent = '₹' + total.toFixed(2);
    };

    const reindex = () => {
        container.querySelectorAll('.doc-rx-row').forEach((row, idx) => {
            const badge = row.querySelector('.doc-rx-num');
            if (badge) badge.textContent = `#${idx + 1}`;
            row.querySelectorAll('[data-field]').forEach((el) => {
                el.name = `prescriptions[${idx}][${el.dataset.field}]`;
            });
        });
    };

    const buildRow = (med = {}) => {
        const div = document.createElement('div');
        div.className = 'border rounded-3 p-3 bg-light doc-rx-row';
        const types = ['Tablet', 'Injection', 'Capsule', 'Syrup', 'Nebulization', 'Dressing', 'Powder', 'Drops'];
        const timings = ['After Food', 'Before Food', 'At Clinic', 'Bedtime', 'SOS / As Needed'];

        div.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge bg-primary doc-rx-num">#1</span>
                <div class="d-flex gap-1">
                    <button type="button" class="btn btn-sm btn-outline-secondary doc-up"><i class="bi bi-arrow-up"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-secondary doc-down"><i class="bi bi-arrow-down"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-danger doc-del"><i class="bi bi-trash"></i></button>
                </div>
            </div>
            <div class="row g-2">
                <div class="col-md-4"><input type="text" data-field="medicine_name" class="form-control form-control-sm" placeholder="Injection or Tablet Name"></div>
                <div class="col-6 col-md-2"><select data-field="medicine_type" class="form-select form-select-sm doc-price-trigger">${types.map((t) => `<option value="${t}">${t}</option>`).join('')}</select></div>
                <div class="col-6 col-md-2"><input type="text" data-field="dosage" class="form-control form-control-sm" placeholder="1-0-1"></div>
                <div class="col-6 col-md-2"><select data-field="timing" class="form-select form-select-sm">${timings.map((t) => `<option value="${t}">${t}</option>`).join('')}</select></div>
                <div class="col-6 col-md-2"><input type="text" data-field="duration" class="form-control form-control-sm" placeholder="3 Days"></div>
                <div class="col-4 col-md-2"><input type="number" min="1" data-field="quantity" class="form-control form-control-sm doc-price-trigger" placeholder="Qty"></div>
                <div class="col-4 col-md-2"><input type="number" step="0.01" min="0" data-field="unit_price" class="form-control form-control-sm doc-price-trigger" placeholder="Price ₹"></div>
                <div class="col-4 col-md-8"><input type="text" data-field="instructions" class="form-control form-control-sm" placeholder="Note for patient/nurse"></div>
            </div>
        `;

        div.querySelector('[data-field="medicine_name"]').value = med.name || '';
        div.querySelector('[data-field="medicine_type"]').value = med.type || 'Tablet';
        div.querySelector('[data-field="dosage"]').value = med.dosage || '1-0-1';
        div.querySelector('[data-field="timing"]').value = med.timing || 'After Food';
        div.querySelector('[data-field="duration"]').value = med.duration || '3 Days';
        div.querySelector('[data-field="quantity"]').value = med.qty || 1;
        div.querySelector('[data-field="unit_price"]').value = med.price || 0;
        div.querySelector('[data-field="instructions"]').value = med.note || '';
        return div;
    };

    addBtn?.addEventListener('click', () => {
        container.appendChild(buildRow());
        reindex();
    });

    document.querySelectorAll('.doc-quick-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            container.appendChild(buildRow(JSON.parse(btn.dataset.med || '{}')));
            reindex();
            recalcFromRows();
        });
    });

    container?.addEventListener('click', (e) => {
        const row = e.target.closest('.doc-rx-row');
        if (!row) return;
        if (e.target.closest('.doc-del')) {
            row.remove();
            reindex();
            recalcFromRows();
        } else if (e.target.closest('.doc-up') && row.previousElementSibling) {
            row.parentNode.insertBefore(row, row.previousElementSibling);
            reindex();
        } else if (e.target.closest('.doc-down') && row.nextElementSibling) {
            row.parentNode.insertBefore(row.nextElementSibling, row);
            reindex();
        }
    });

    container?.addEventListener('input', (e) => {
        if (e.target.classList.contains('doc-price-trigger')) {
            recalcFromRows();
        }
    });

    document.querySelectorAll('.doc-fee-box').forEach((el) => el.addEventListener('input', updateTotal));
});
</script>
@endpush
