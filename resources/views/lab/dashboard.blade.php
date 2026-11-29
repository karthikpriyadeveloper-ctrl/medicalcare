@php
    $layout = auth()->user()->isAdmin() || auth()->user()->isSuperAdmin() ? 'layouts.admin' : 'layouts.panel';
@endphp
@extends($layout)

@section('title', 'Laboratory & Diagnostics - Medicare Clinic')
@section('page-title', 'Laboratory Worklist & Diagnostic Orders')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Awaiting Sample" :value="$stats['ordered']" icon="bi-droplet" color="warning" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Sample Collected" :value="$stats['sample_collected']" icon="bi-eyedropper" color="info" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Testing In Progress" :value="$stats['in_progress']" icon="bi-hourglass-split" color="primary" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Reports Ready Today" :value="$stats['completed_today']" icon="bi-file-earmark-check" color="success" />
    </div>
</div>

@can('lab.order')
<div class="mc-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-plus-square text-primary me-2"></i>Create Lab Test Order</h5>
        <a href="{{ route('lab.catalog') }}" class="btn btn-sm btn-outline-secondary">Test Catalog</a>
    </div>
    @if($patients->isEmpty() || $labTests->isEmpty())
        <div class="alert alert-warning small mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <i class="bi bi-exclamation-triangle me-2"></i>
                <strong>Prerequisites needed:</strong>
                @if($patients->isEmpty()) Register at least one Patient @endif
                @if($patients->isEmpty() && $labTests->isEmpty()) and @endif
                @if($labTests->isEmpty()) add at least one Diagnostic Lab Test @endif
                before creating a Lab Order.
            </div>
            <div class="d-flex gap-2">
                @if($patients->isEmpty())
                    <a href="{{ route('clinic.patients.create') }}" class="btn btn-sm btn-warning">Register Patient</a>
                @endif
                @if($labTests->isEmpty())
                    <a href="{{ route('lab.catalog') }}" class="btn btn-sm btn-warning">Add Lab Tests</a>
                @endif
            </div>
        </div>
    @endif
    <form method="POST" action="{{ route('lab.orders.store') }}" class="row g-2">
        @csrf
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Patient *</label>
            <select name="patient_id" class="form-select form-select-sm" required>
                <option value="">Select Patient</option>
                @foreach($patients as $patient)
                    <option value="{{ $patient->id }}" @selected((string) old('patient_id') === (string) $patient->id)>{{ $patient->name }} ({{ $patient->patient_code }})</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Priority *</label>
            <select name="priority" class="form-select form-select-sm" required>
                @foreach(\App\Models\LabOrder::PRIORITIES as $key => $label)
                    <option value="{{ $key }}" @selected(old('priority') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold mb-1">Clinical Notes</label>
            <input type="text" name="clinical_notes" value="{{ old('clinical_notes') }}" class="form-control form-control-sm" placeholder="Fasting required, suspected infection...">
        </div>
        <div class="col-12">
            <label class="form-label small fw-semibold mb-1">Select Diagnostic Tests *</label>
            <div class="d-flex flex-wrap gap-2">
                @forelse($labTests as $test)
                    <div class="form-check form-check-inline border rounded px-3 py-1 bg-light m-0">
                        <input class="form-check-input" type="checkbox" name="lab_test_ids[]" value="{{ $test->id }}" id="labTest{{ $test->id }}">
                        <label class="form-check-label small" for="labTest{{ $test->id }}">{{ $test->name }} (₹{{ number_format((float) $test->price, 0) }})</label>
                    </div>
                @empty
                    <div class="text-muted small">No active lab tests configured yet. <a href="{{ route('lab.catalog') }}">Add Lab Tests in Catalog</a>.</div>
                @endforelse
            </div>
        </div>
        <div class="col-12 mt-2">
            <button type="submit" class="btn btn-primary btn-sm" @disabled($patients->isEmpty() || $labTests->isEmpty())><i class="bi bi-send me-1"></i> Submit Lab Order</button>
        </div>
    </form>
</div>
@endcan

<div class="mc-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h5 class="fw-bold mb-0"><i class="bi bi-microscope text-primary me-2"></i>Diagnostic Orders Queue</h5>
        <a href="{{ route('lab.catalog') }}" class="btn btn-sm btn-outline-primary">Manage Test Catalog</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Order #</th>
                    <th>Patient</th>
                    <th>Tests</th>
                    <th>Status</th>
                    <th>Total</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr class="small">
                        <td class="fw-semibold">{{ $order->order_number }}</td>
                        <td>
                            <div class="fw-semibold">{{ $order->patient?->name }}</div>
                            <div class="text-muted">{{ $order->patient?->patient_code }}</div>
                        </td>
                        <td>{{ $order->items->pluck('test_name')->implode(', ') }}</td>
                        <td><span class="badge {{ $order->statusBadgeClass() }}">{{ \App\Models\LabOrder::STATUSES[$order->status] ?? $order->status }}</span></td>
                        <td class="fw-semibold">₹{{ number_format((float) $order->total_amount, 2) }}</td>
                        <td class="text-end">
                            <a href="{{ route('lab.orders.show', $order) }}" class="btn btn-sm btn-outline-primary py-0 px-2">Open Order</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No lab orders found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $orders->links() }}</div>
</div>
@endsection
