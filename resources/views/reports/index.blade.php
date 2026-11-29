@php
    $layout = auth()->user()->isAdmin() || auth()->user()->isSuperAdmin() ? 'layouts.admin' : 'layouts.panel';
@endphp
@extends($layout)

@section('title', 'Clinic Reports & Analytics - Medicare Clinic')
@section('page-title', 'Financial, Clinical, Pharmacy & Lab Reports')

@section('content')
<div class="mc-card p-4 mb-4">
    <form method="GET" action="{{ route('reports.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">From Date</label>
            <input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">To Date</label>
            <input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary btn-sm w-100">Apply Range</button>
        </div>
        @can('reports.export')
        <div class="col-md-4 d-flex gap-1 justify-content-end flex-wrap">
            <a href="{{ route('reports.export', ['dataset' => 'invoices', 'from' => $from, 'to' => $to]) }}" data-no-loader class="btn btn-sm btn-outline-success"><i class="bi bi-download me-1"></i>Invoices CSV</a>
            <a href="{{ route('reports.export', ['dataset' => 'visits', 'from' => $from, 'to' => $to]) }}" data-no-loader class="btn btn-sm btn-outline-primary"><i class="bi bi-download me-1"></i>Visits CSV</a>
            <a href="{{ route('reports.export', ['dataset' => 'pharmacy', 'from' => $from, 'to' => $to]) }}" data-no-loader class="btn btn-sm btn-outline-warning"><i class="bi bi-download me-1"></i>Pharmacy CSV</a>
            <a href="{{ route('reports.export', ['dataset' => 'lab', 'from' => $from, 'to' => $to]) }}" data-no-loader class="btn btn-sm btn-outline-info"><i class="bi bi-download me-1"></i>Lab CSV</a>
            <a href="{{ route('reports.export', ['dataset' => 'expenses', 'from' => $from, 'to' => $to]) }}" data-no-loader class="btn btn-sm btn-outline-danger"><i class="bi bi-download me-1"></i>Expenses CSV</a>
        </div>
        @endcan
    </form>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="mc-card p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-cash-stack text-success me-2"></i>Financial Summary</h5>
            <dl class="row mb-0 small">
                <dt class="col-7 text-muted">Active Invoices Issued</dt><dd class="col-5 text-end fw-bold">{{ $financial['invoice_count'] }}</dd>
                <dt class="col-7 text-muted">Gross Billed Amount</dt><dd class="col-5 text-end fw-bold">₹{{ number_format($financial['gross_billed'], 2) }}</dd>
                <dt class="col-7 text-muted">Invoice Payments Collected</dt><dd class="col-5 text-end text-success fw-bold">₹{{ number_format($financial['collected'], 2) }}</dd>
                <dt class="col-7 text-muted">Refunds Processed</dt><dd class="col-5 text-end text-danger fw-bold">₹{{ number_format($financial['refunded'], 2) }}</dd>
                <dt class="col-7 text-muted">Outstanding Receivables</dt><dd class="col-5 text-end text-warning-emphasis fw-bold">₹{{ number_format($financial['outstanding'], 2) }}</dd>
                <dt class="col-7 text-muted">Outpatient Desk Collections</dt><dd class="col-5 text-end fw-bold">₹{{ number_format($financial['visit_bill_revenue'], 2) }}</dd>
                <dt class="col-7 text-muted">Operating Expenses</dt><dd class="col-5 text-end text-danger fw-bold">-₹{{ number_format($financial['expenses'], 2) }}</dd>
                <dt class="col-7 text-muted border-top pt-2">Estimated Net Profit</dt><dd class="col-5 text-end border-top pt-2 fw-bold {{ $financial['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">₹{{ number_format($financial['net_profit'], 2) }}</dd>
            </dl>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="mc-card p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-heart-pulse text-primary me-2"></i>Clinical Operations</h5>
            <dl class="row mb-0 small">
                <dt class="col-7 text-muted">Total Outpatient Visits</dt><dd class="col-5 text-end fw-bold">{{ $clinical['total_visits'] }}</dd>
                <dt class="col-7 text-muted">Completed Visits</dt><dd class="col-5 text-end text-success fw-bold">{{ $clinical['completed_visits'] }}</dd>
                <dt class="col-7 text-muted">New Patient Registrations</dt><dd class="col-5 text-end fw-bold">{{ $clinical['new_patients'] }}</dd>
                <dt class="col-7 text-muted">Doctor Orders Completed</dt><dd class="col-5 text-end fw-bold">{{ $clinical['doctor_orders_completed'] }}</dd>
            </dl>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="mc-card p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-capsule text-warning me-2"></i>Pharmacy Performance</h5>
            <dl class="row mb-0 small">
                <dt class="col-7 text-muted">Dispensation Transactions</dt><dd class="col-5 text-end fw-bold">{{ $pharmacy['dispensations_count'] }}</dd>
                <dt class="col-7 text-muted">Dispensed Value</dt><dd class="col-5 text-end fw-bold">₹{{ number_format($pharmacy['dispensed_value'], 2) }}</dd>
                <dt class="col-7 text-muted">Low Stock Medicines</dt><dd class="col-5 text-end text-danger fw-bold">{{ $pharmacy['low_stock_items'] }}</dd>
                <dt class="col-7 text-muted">Batches Expiring Within 30 Days</dt><dd class="col-5 text-end text-danger fw-bold">{{ $pharmacy['expiring_batches_30d'] }}</dd>
            </dl>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="mc-card p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-microscope text-info me-2"></i>Laboratory Diagnostics</h5>
            <dl class="row mb-0 small">
                <dt class="col-7 text-muted">Total Lab Orders</dt><dd class="col-5 text-end fw-bold">{{ $laboratory['total_lab_orders'] }}</dd>
                <dt class="col-7 text-muted">Verified Reports Published</dt><dd class="col-5 text-end text-success fw-bold">{{ $laboratory['completed_lab_orders'] }}</dd>
                <dt class="col-7 text-muted">Lab Order Value</dt><dd class="col-5 text-end fw-bold">₹{{ number_format($laboratory['lab_revenue'], 2) }}</dd>
            </dl>
        </div>
    </div>
</div>
@endsection
