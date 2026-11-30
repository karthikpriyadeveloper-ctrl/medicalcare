@php
    $layout = auth()->user()->isAdmin() || auth()->user()->isSuperAdmin() ? 'layouts.admin' : 'layouts.panel';
@endphp
@extends($layout)

@section('title', 'Pharmacy & Dispensing Desk - Medicare Clinic')
@section('page-title', 'Pharmacy Inventory & Prescription Dispensing')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Active Medicines" :value="$stats['total_medicines']" icon="bi-capsule" color="primary" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Pending Prescriptions" :value="$stats['pending_prescriptions']" icon="bi-prescription2" color="info" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Low Stock Alerts" :value="$stats['low_stock_count']" icon="bi-exclamation-triangle" color="warning" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Expiring Within 30d" :value="$stats['expiring_soon_count']" icon="bi-calendar-x" color="danger" />
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="mc-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0"><i class="bi bi-prescription2 text-primary me-2"></i>Pending Prescription Dispensing Queue</h5>
                <a href="{{ route('pharmacy.inventory') }}" class="btn btn-sm btn-outline-primary">Manage Inventory &amp; Batches</a>
            </div>
            @if($medicines->isEmpty())
                <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <span class="small"><i class="bi bi-exclamation-triangle me-2"></i>No active medicines in pharmacy inventory yet. Add medicines and stock batches before dispensing prescriptions.</span>
                    <a href="{{ route('pharmacy.inventory') }}" class="btn btn-sm btn-warning">Add Medicines</a>
                </div>
            @endif
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Visit / Patient</th>
                            <th>Prescribed Medicine</th>
                            <th>Qty Remaining</th>
                            <th class="text-end">Dispense (FEFO)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pendingPrescriptions as $rx)
                            @php
                                $remaining = max(0, (int) $rx->quantity - (int) $rx->dispensed_quantity);
                                $rxNameLower = strtolower((string) $rx->medicine_name);
                                $matchedMed = $medicines->first(fn ($m) => strtolower($m->name) === $rxNameLower || str_contains($rxNameLower, strtolower($m->name)));
                            @endphp
                            <tr class="small">
                                <td>
                                    <div class="fw-semibold">{{ $rx->visit?->patient_name ?? 'Patient' }}</div>
                                    <div class="text-muted">{{ $rx->visit?->visit_number }}</div>
                                </td>
                                <td>
                                    <div class="fw-bold">{{ $rx->medicine_name }}</div>
                                    <div class="text-muted">{{ $rx->dosage }} · {{ $rx->timing }} · {{ $rx->duration }}</div>
                                </td>
                                <td><span class="badge bg-warning-subtle text-warning-emphasis">{{ $remaining }} / {{ $rx->quantity }}</span></td>
                                <td class="text-end" style="min-width: 240px;">
                                    @can('prescriptions.dispense')
                                        @if($medicines->isEmpty())
                                            <a href="{{ route('pharmacy.inventory') }}" class="btn btn-sm btn-outline-warning py-0">Add Inventory First</a>
                                        @else
                                            <form method="POST" action="{{ route('pharmacy.prescriptions.dispense', $rx) }}" class="d-flex flex-wrap gap-1 justify-content-end">
                                                @csrf
                                                <select name="pharmacy_medicine_id" class="form-select form-select-sm" style="max-width: 185px;" required>
                                                    <option value="">-- Select Medicine --</option>
                                                    @foreach($medicines as $med)
                                                        <option value="{{ $med->id }}" @selected($matchedMed && $matchedMed->id === $med->id)>{{ $med->name }} ({{ $med->availableStock() }})</option>
                                                    @endforeach
                                                </select>
                                                <input type="number" name="quantity" value="{{ $remaining }}" min="1" max="{{ $remaining }}" class="form-control form-control-sm" style="width: 65px;" required>
                                                <button type="submit" class="btn btn-sm btn-success">Dispense</button>
                                            </form>
                                        @endif
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">All visit prescriptions have been dispensed.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mc-card p-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-clock-history text-secondary me-2"></i>Recent Dispensations</h5>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Time</th>
                            <th>Medicine &amp; Batch</th>
                            <th>Qty</th>
                            <th>Amount</th>
                            <th>Pharmacist</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentDispensations as $disp)
                            <tr class="small">
                                <td class="text-muted text-nowrap">{{ $disp->dispensed_at?->format('d M H:i') }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $disp->medicine?->name }}</div>
                                    <div class="text-muted">Batch: {{ $disp->batch?->batch_number ?? '—' }}</div>
                                </td>
                                <td>{{ $disp->quantity }}</td>
                                <td class="fw-semibold">₹{{ number_format((float) $disp->total_amount, 2) }}</td>
                                <td>{{ $disp->dispensedBy?->name ?? 'Staff' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">No recent dispensations logged.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="mc-card p-4 mb-4">
            <h6 class="fw-bold text-warning-emphasis mb-3"><i class="bi bi-exclamation-triangle-fill me-2"></i>Low Stock Alerts</h6>
            @forelse($lowStockMedicines as $med)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
                    <div>
                        <div class="fw-semibold">{{ $med->name }}</div>
                        <div class="text-muted">Reorder at {{ $med->reorder_level }}</div>
                    </div>
                    <span class="badge bg-danger-subtle text-danger-emphasis">{{ $med->availableStock() }} left</span>
                </div>
            @empty
                <div class="text-muted small">All medicines are above reorder levels.</div>
            @endforelse
        </div>

        <div class="mc-card p-4">
            <h6 class="fw-bold text-danger mb-3"><i class="bi bi-calendar-x-fill me-2"></i>Near-Expiry Batches (30 Days)</h6>
            @forelse($expiringBatches as $batch)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
                    <div>
                        <div class="fw-semibold">{{ $batch->medicine?->name }}</div>
                        <div class="text-muted">Batch {{ $batch->batch_number }} · {{ $batch->quantity_available }} units</div>
                    </div>
                    <span class="badge bg-danger text-white">{{ $batch->expiry_date?->format('d M Y') }}</span>
                </div>
            @empty
                <div class="text-muted small">No batches expiring within 30 days.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
