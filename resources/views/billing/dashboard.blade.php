@php
    $layout = auth()->user()->isAdmin() || auth()->user()->isSuperAdmin() ? 'layouts.admin' : 'layouts.panel';
@endphp
@extends($layout)

@section('title', 'Billing & Invoices - Medicare Clinic')
@section('page-title', 'Billing, Invoices & Payment Collections')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Total Invoiced" :value="'₹'.number_format($stats['total_invoiced'], 2)" icon="bi-receipt" color="primary" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Net Collected" :value="'₹'.number_format($stats['net_collected'], 2)" icon="bi-cash-stack" color="success" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Outstanding Balance" :value="'₹'.number_format($stats['outstanding_due'], 2)" icon="bi-hourglass-split" color="warning" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Refunds Issued" :value="'₹'.number_format($stats['total_refunded'], 2)" icon="bi-arrow-counterclockwise" color="danger" />
    </div>
</div>

@can('invoices.create')
<div class="mc-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-file-earmark-plus text-primary me-2"></i>Create Patient Invoice</h5>
        @can('reports.view')
            <a href="{{ route('reports.index') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-graph-up me-1"></i> Financial Reports</a>
        @endcan
    </div>
    @if($patients->isEmpty())
        <div class="alert alert-warning small d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <span><i class="bi bi-exclamation-triangle me-2"></i><strong>Prerequisite Missing:</strong> Register at least one Patient before generating clinic invoices.</span>
            <a href="{{ route('clinic.patients.create') }}" class="btn btn-sm btn-warning">Register Patient</a>
        </div>
    @endif
    <form method="POST" action="{{ route('billing.invoices.store') }}" class="row g-2">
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
            <label class="form-label small fw-semibold mb-1">Discount (₹)</label>
            <input type="number" step="0.01" min="0" name="discount_amount" value="{{ old('discount_amount', 0) }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Tax Rate (%)</label>
            <input type="number" step="0.01" min="0" max="50" name="tax_rate" value="{{ old('tax_rate', $defaultTaxRate) }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Notes</label>
            <input type="text" name="notes" value="{{ old('notes') }}" class="form-control form-control-sm" placeholder="Billing notes...">
        </div>

        <div class="col-md-2">
            <select name="items[0][item_type]" class="form-select form-select-sm">
                <option value="consultation">Consultation</option>
                <option value="procedure">Procedure</option>
                <option value="pharmacy">Pharmacy</option>
                <option value="lab">Laboratory</option>
            </select>
        </div>
        <div class="col-md-5">
            <input type="text" name="items[0][description]" value="{{ old('items.0.description') }}" class="form-control form-control-sm" placeholder="Line item description *" required>
        </div>
        <div class="col-md-1">
            <input type="number" name="items[0][quantity]" value="{{ old('items.0.quantity', 1) }}" min="1" class="form-control form-control-sm" required>
        </div>
        <div class="col-md-2">
            <input type="number" step="0.01" min="0" name="items[0][unit_price]" value="{{ old('items.0.unit_price') }}" class="form-control form-control-sm" placeholder="Unit ₹ *" required>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary btn-sm w-100" @disabled($patients->isEmpty())>Issue Invoice</button>
        </div>
    </form>
</div>
@endcan

<div class="mc-card p-4">
    <form method="GET" action="{{ route('billing.dashboard') }}" class="row g-2 mb-3">
        <div class="col-md-5">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search invoice # or patient...">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Statuses</option>
                @foreach(\App\Models\ClinicInvoice::STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-outline-primary btn-sm w-100">Filter</button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Invoice #</th>
                    <th>Date</th>
                    <th>Patient</th>
                    <th>Total</th>
                    <th>Balance Due</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $inv)
                    <tr class="small">
                        <td class="fw-bold">{{ $inv->invoice_number }}</td>
                        <td>{{ $inv->issue_date?->format('d M Y') }}</td>
                        <td>
                            <div class="fw-semibold">{{ $inv->patient?->name }}</div>
                            <div class="text-muted">{{ $inv->patient?->patient_code }}</div>
                        </td>
                        <td class="fw-semibold">₹{{ number_format((float) $inv->total_amount, 2) }}</td>
                        <td class="{{ (float) $inv->balance_due > 0 ? 'text-danger fw-bold' : 'text-success' }}">₹{{ number_format((float) $inv->balance_due, 2) }}</td>
                        <td><span class="badge {{ $inv->statusBadgeClass() }}">{{ \App\Models\ClinicInvoice::STATUSES[$inv->status] ?? $inv->status }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('billing.invoices.show', $inv) }}" class="btn btn-sm btn-outline-primary py-0 px-2">View / Collect</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No clinic invoices found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $invoices->links() }}</div>
</div>
@endsection
