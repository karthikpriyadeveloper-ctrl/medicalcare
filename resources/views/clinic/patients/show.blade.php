@php
    $layout = auth()->user()->isAdmin() || auth()->user()->isSuperAdmin() ? 'layouts.admin' : 'layouts.panel';
@endphp
@extends($layout)

@section('title', "Patient Chart: {$patient->name} - Medicare Clinic")
@section('page-title', "Patient Chart — {$patient->name} ({$patient->patient_code})")

@section('content')
<div class="mc-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h4 class="mb-0 fw-bold">{{ $patient->name }}</h4>
                <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle">{{ $patient->patient_code }}</span>
                @if($patient->blood_group)
                    <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle">{{ $patient->blood_group }}</span>
                @endif
            </div>
            <div class="small text-muted">
                {{ $patient->gender ?? 'Unspecified' }}{{ $patient->age ? ' · '.$patient->age.' years' : '' }}
                · <i class="bi bi-telephone"></i> {{ $patient->phone }}
                @if($patient->email) · <i class="bi bi-envelope"></i> {{ $patient->email }} @endif
            </div>
            @if($patient->allergies)
                <div class="alert alert-warning py-1 px-2 mt-2 mb-0 small d-inline-block">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> <strong>Allergies:</strong> {{ $patient->allergies }}
                </div>
            @endif
            @if($patient->chronic_conditions)
                <div class="alert alert-info py-1 px-2 mt-2 mb-0 small d-inline-block ms-1">
                    <i class="bi bi-heart-pulse-fill me-1"></i> <strong>Chronic:</strong> {{ $patient->chronic_conditions }}
                </div>
            @endif
        </div>
        <div class="d-flex gap-2">
            @can('patients.update')
                <a href="{{ route('clinic.patients.edit', $patient) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil me-1"></i> Edit Profile</a>
                <form method="POST" action="{{ route('clinic.patients.destroy', $patient) }}" onsubmit="return confirm('Delete this patient record permanently?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i> Delete</button>
                </form>
            @endcan
            <a href="{{ route('clinic.patients.index') }}" class="btn btn-sm btn-outline-secondary">Back to Directory</a>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Vital Signs Column -->
    <div class="col-lg-6">
        <div class="mc-card p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-activity text-danger me-2"></i>Vital Signs History</h5>

            @can('vitals.record')
                <form method="POST" action="{{ route('clinic.patients.vitals.store', $patient) }}" class="bg-light border rounded-3 p-3 mb-4">
                    @csrf
                    <div class="small fw-bold text-primary mb-2">Record New Vitals</div>
                    <div class="row g-2">
                        <div class="col-6 col-md-4">
                            <input type="number" name="blood_pressure_systolic" class="form-control form-control-sm" placeholder="BP Sys (120)">
                        </div>
                        <div class="col-6 col-md-4">
                            <input type="number" name="blood_pressure_diastolic" class="form-control form-control-sm" placeholder="BP Dia (80)">
                        </div>
                        <div class="col-6 col-md-4">
                            <input type="number" step="0.1" name="temperature" class="form-control form-control-sm" placeholder="Temp °F (98.6)">
                        </div>
                        <div class="col-6 col-md-3">
                            <input type="number" name="pulse_rate" class="form-control form-control-sm" placeholder="Pulse">
                        </div>
                        <div class="col-6 col-md-3">
                            <input type="number" name="spo2" class="form-control form-control-sm" placeholder="SpO2 %">
                        </div>
                        <div class="col-6 col-md-3">
                            <input type="number" step="0.1" name="weight_kg" class="form-control form-control-sm" placeholder="Wt (kg)">
                        </div>
                        <div class="col-6 col-md-3">
                            <input type="number" step="0.1" name="height_cm" class="form-control form-control-sm" placeholder="Ht (cm)">
                        </div>
                        <div class="col-md-4">
                            <input type="number" step="0.1" name="blood_glucose" class="form-control form-control-sm" placeholder="Glucose mg/dL">
                        </div>
                        <div class="col-md-5">
                            <input type="text" name="notes" class="form-control form-control-sm" placeholder="Vitals note (optional)">
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary btn-sm w-100">Save Vitals</button>
                        </div>
                    </div>
                </form>
            @endcan

            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>BP</th>
                            <th>Temp / Pulse / SpO2</th>
                            <th>Wt / BMI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($patient->vitalRecords as $vital)
                            <tr class="small">
                                <td class="text-muted text-nowrap">{{ $vital->recorded_at?->format('d M Y H:i') }}</td>
                                <td class="fw-semibold">{{ $vital->blood_pressure ?? '—' }}</td>
                                <td>
                                    {{ $vital->temperature ? $vital->temperature.'°F' : '—' }}
                                    · {{ $vital->pulse_rate ? $vital->pulse_rate.' bpm' : '—' }}
                                    · {{ $vital->spo2 ? $vital->spo2.'%' : '—' }}
                                </td>
                                <td>
                                    {{ $vital->weight_kg ? $vital->weight_kg.' kg' : '—' }}
                                    @if($vital->bmi)
                                        <span class="badge bg-info-subtle text-info-emphasis">BMI {{ $vital->bmi }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">No vital records yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Medical History Column -->
    <div class="col-lg-6">
        <div class="mc-card p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-file-earmark-medical text-primary me-2"></i>Medical History &amp; Private Documents</h5>

            @can('medical_records.manage')
                <form method="POST" action="{{ route('clinic.patients.medical-records.store', $patient) }}" enctype="multipart/form-data" class="bg-light border rounded-3 p-3 mb-4">
                    @csrf
                    <div class="small fw-bold text-primary mb-2">Add Clinical Record</div>
                    <div class="row g-2">
                        <div class="col-md-5">
                            <select name="record_type" class="form-select form-select-sm" required>
                                @foreach($recordTypes as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-7">
                            <input type="text" name="title" class="form-control form-control-sm" placeholder="Record title / Diagnosis..." required>
                        </div>
                        <div class="col-12">
                            <textarea name="summary" rows="2" class="form-control form-control-sm" placeholder="Clinical summary, findings, history..." required></textarea>
                        </div>
                        <div class="col-md-6">
                            <input type="file" name="attachment" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                        </div>
                        <div class="col-md-3 d-flex align-items-center">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_confidential" value="1" id="isConfidential">
                                <label class="form-check-label small" for="isConfidential">Confidential</label>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary btn-sm w-100">Add Record</button>
                        </div>
                    </div>
                </form>
            @endcan

            <div class="d-flex flex-column gap-3">
                @forelse($medicalRecords as $record)
                    <div class="border rounded-3 p-3">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <span class="badge bg-primary-subtle text-primary-emphasis">{{ $recordTypes[$record->record_type] ?? $record->record_type }}</span>
                                @if($record->is_confidential)
                                    <span class="badge bg-danger-subtle text-danger-emphasis">Confidential</span>
                                @endif
                                <h6 class="fw-bold mt-1 mb-1">{{ $record->title }}</h6>
                            </div>
                            <small class="text-muted text-nowrap">{{ $record->recorded_at?->format('d M Y') }}</small>
                        </div>
                        <p class="small mb-2 text-secondary">{{ $record->summary }}</p>
                        <div class="d-flex justify-content-between align-items-center small">
                            <span class="text-muted">By {{ $record->doctor?->name ?? $record->creator?->name ?? 'Clinician' }}</span>
                            @if($record->attachment_path)
                                <a href="{{ route('clinic.medical-records.attachment', $record) }}" data-no-loader class="btn btn-sm btn-outline-primary py-0 px-2">
                                    <i class="bi bi-lock-fill me-1"></i> Download Private File
                                </a>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-3 small">No medical history records available.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Clinical Doctor Orders Section -->
<div class="mc-card p-4 mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-clipboard2-check text-primary me-2"></i>Doctor Orders</h5>
        @can('doctor_orders.view')
            <a href="{{ route('clinic.orders.index') }}" class="btn btn-sm btn-outline-primary">Open Orders Queue</a>
        @endcan
    </div>

    @can('doctor_orders.create')
        <form method="POST" action="{{ route('clinic.orders.store') }}" class="bg-light border rounded-3 p-3 mb-3 row g-2">
            @csrf
            <input type="hidden" name="patient_id" value="{{ $patient->id }}">
            <div class="col-md-2">
                <select name="order_type" class="form-select form-select-sm" required>
                    @foreach(\App\Models\DoctorOrder::ORDER_TYPES as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="priority" class="form-select form-select-sm" required>
                    @foreach(\App\Models\DoctorOrder::PRIORITIES as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <input type="text" name="title" class="form-control form-control-sm" placeholder="Order title..." required>
            </div>
            <div class="col-md-3">
                <input type="text" name="instructions" class="form-control form-control-sm" placeholder="Instructions..." required>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">Issue Order</button>
            </div>
        </form>
    @endcan

    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Order #</th>
                    <th>Title &amp; Instructions</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Recorded</th>
                </tr>
            </thead>
            <tbody>
                @forelse($patient->doctorOrders as $order)
                    <tr class="small">
                        <td class="fw-semibold text-nowrap">{{ $order->order_number }}</td>
                        <td>
                            <div class="fw-semibold">{{ $order->title }}</div>
                            <div class="text-muted">{{ $order->instructions }}</div>
                        </td>
                        <td><span class="badge {{ $order->priorityBadgeClass() }}">{{ \App\Models\DoctorOrder::PRIORITIES[$order->priority] ?? $order->priority }}</span></td>
                        <td><span class="badge {{ $order->statusBadgeClass() }}">{{ \App\Models\DoctorOrder::STATUSES[$order->status] ?? $order->status }}</span></td>
                        <td class="text-muted text-nowrap">{{ $order->created_at?->format('d M Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">No doctor orders recorded for this patient.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Prescriptions & Lab Reports Summary -->
<div class="row g-4 mt-1">
    <div class="col-lg-6">
        <div class="mc-card p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-prescription2 text-success me-2"></i>Visit Prescriptions</h5>
            @php($allPrescriptions = $patient->visits->flatMap(fn ($v) => $v->prescriptions))
            @if($allPrescriptions->isNotEmpty())
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Medicine</th><th>Dosage / Timing</th><th>Qty</th></tr>
                        </thead>
                        <tbody>
                            @foreach($allPrescriptions->take(15) as $rx)
                                <tr class="small">
                                    <td class="fw-semibold">{{ $rx->medicine_name }} <span class="text-muted">({{ $rx->medicine_type }})</span></td>
                                    <td>{{ $rx->dosage }} · {{ $rx->timing }} · {{ $rx->duration }}</td>
                                    <td>{{ $rx->quantity }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-muted small">No prescriptions recorded yet.</div>
            @endif
        </div>
    </div>
    <div class="col-lg-6">
        <div class="mc-card p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-microscope text-info me-2"></i>Laboratory Orders &amp; Reports</h5>
            @forelse($patient->labOrders as $lOrder)
                <div class="border rounded-3 p-2 mb-2 small d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fw-bold">{{ $lOrder->order_number }} · <span class="badge {{ $lOrder->statusBadgeClass() }}">{{ \App\Models\LabOrder::STATUSES[$lOrder->status] ?? $lOrder->status }}</span></div>
                        <div class="text-muted">{{ $lOrder->items->pluck('test_name')->implode(', ') }}</div>
                    </div>
                    <div class="d-flex gap-1">
                        <a href="{{ route('lab.orders.show', $lOrder) }}" class="btn btn-sm btn-outline-primary py-0 px-2">View</a>
                        @if($lOrder->report_path)
                            <a href="{{ route('lab.orders.report', $lOrder) }}" data-no-loader class="btn btn-sm btn-success py-0 px-2"><i class="bi bi-download"></i></a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-muted small">No laboratory reports for this patient yet.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
