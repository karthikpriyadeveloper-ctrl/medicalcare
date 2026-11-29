@php
    $layout = auth()->user()->isAdmin() || auth()->user()->isSuperAdmin() ? 'layouts.admin' : 'layouts.panel';
@endphp
@extends($layout)

@section('title', "Invoice {$invoice->invoice_number} - Medicare Clinic")
@section('page-title', "Invoice — {$invoice->invoice_number}")

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="mc-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <h4 class="fw-bold mb-1">{{ $invoice->invoice_number }}</h4>
                    <div class="small text-muted">
                        Patient: <strong>{{ $invoice->patient?->name }}</strong> ({{ $invoice->patient?->patient_code }})
                        · Issued {{ $invoice->issue_date?->format('d M Y') }}
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <span class="badge {{ $invoice->statusBadgeClass() }} fs-6">{{ \App\Models\ClinicInvoice::STATUSES[$invoice->status] ?? $invoice->status }}</span>
                    <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer me-1"></i> Print</button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Category</th>
                            <th>Description</th>
                            <th class="text-end">Qty</th>
                            <th class="text-end">Unit Price</th>
                            <th class="text-end">Line Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($invoice->items as $item)
                            <tr class="small">
                                <td><span class="badge bg-light text-dark border">{{ ucfirst($item->item_type) }}</span></td>
                                <td class="fw-semibold">{{ $item->description }}</td>
                                <td class="text-end">{{ $item->quantity }}</td>
                                <td class="text-end">₹{{ number_format((float) $item->unit_price, 2) }}</td>
                                <td class="text-end fw-semibold">₹{{ number_format((float) $item->line_total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="small">
                        <tr><td colspan="4" class="text-end">Subtotal</td><td class="text-end">₹{{ number_format((float) $invoice->subtotal, 2) }}</td></tr>
                        @if((float) $invoice->discount_amount > 0)
                            <tr><td colspan="4" class="text-end text-success">Discount</td><td class="text-end text-success">-₹{{ number_format((float) $invoice->discount_amount, 2) }}</td></tr>
                        @endif
                        <tr><td colspan="4" class="text-end">Tax ({{ $invoice->tax_rate }}%)</td><td class="text-end">₹{{ number_format((float) $invoice->tax_amount, 2) }}</td></tr>
                        <tr class="fw-bold fs-6"><td colspan="4" class="text-end">Grand Total</td><td class="text-end">₹{{ number_format((float) $invoice->total_amount, 2) }}</td></tr>
                        <tr><td colspan="4" class="text-end text-success">Net Collected</td><td class="text-end text-success">₹{{ number_format($invoice->netCollected(), 2) }}</td></tr>
                        <tr class="fw-bold"><td colspan="4" class="text-end">Balance Due</td><td class="text-end text-danger">₹{{ number_format((float) $invoice->balance_due, 2) }}</td></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="mc-card p-4">
            <h6 class="fw-bold mb-3">Payment &amp; Refund Ledger</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Method</th>
                            <th>Reference</th>
                            <th>Recorded By</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($invoice->payments as $pmt)
                            <tr class="small">
                                <td>{{ $pmt->paid_at?->format('d M Y H:i') }}</td>
                                <td><span class="badge {{ $pmt->type === 'refund' ? 'bg-danger-subtle text-danger-emphasis' : 'bg-success-subtle text-success-emphasis' }}">{{ ucfirst($pmt->type) }}</span></td>
                                <td>{{ \App\Models\ClinicInvoice::PAYMENT_METHODS[$pmt->payment_method] ?? $pmt->payment_method }}</td>
                                <td>{{ $pmt->reference_number ?? '—' }}</td>
                                <td>{{ $pmt->recorder?->name ?? 'Staff' }}</td>
                                <td class="text-end fw-semibold {{ $pmt->type === 'refund' ? 'text-danger' : 'text-success' }}">
                                    {{ $pmt->type === 'refund' ? '-' : '+' }}₹{{ number_format((float) $pmt->amount, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">No payments recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        @if((float) $invoice->balance_due > 0 && $invoice->status !== 'void')
            @can('payments.record')
            <div class="mc-card p-4 mb-4">
                <h6 class="fw-bold mb-3"><i class="bi bi-cash-coin text-success me-2"></i>Collect Payment</h6>
                <form method="POST" action="{{ route('billing.invoices.payments.store', $invoice) }}" class="d-flex flex-column gap-2">
                    @csrf
                    <input type="number" step="0.01" min="0.01" name="amount" value="{{ $invoice->balance_due }}" max="{{ $invoice->balance_due }}" class="form-control form-control-sm" required>
                    <select name="payment_method" class="form-select form-select-sm" required>
                        @foreach(\App\Models\ClinicInvoice::PAYMENT_METHODS as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="reference_number" class="form-control form-control-sm" placeholder="UPI / Card / Receipt Ref">
                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="Notes (optional)">
                    <button type="submit" class="btn btn-success btn-sm">Record Payment</button>
                </form>
            </div>
            @endcan
        @endif

        @if($invoice->netCollected() > 0)
            @can('payments.refund')
            <div class="mc-card p-4 mb-4">
                <h6 class="fw-bold text-danger mb-3"><i class="bi bi-arrow-counterclockwise me-2"></i>Issue Refund</h6>
                <form method="POST" action="{{ route('billing.invoices.refunds.store', $invoice) }}" class="d-flex flex-column gap-2">
                    @csrf
                    <input type="number" step="0.01" min="0.01" name="amount" value="{{ $invoice->netCollected() }}" max="{{ $invoice->netCollected() }}" class="form-control form-control-sm" required>
                    <select name="payment_method" class="form-select form-select-sm" required>
                        @foreach(\App\Models\ClinicInvoice::PAYMENT_METHODS as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="reference_number" class="form-control form-control-sm" placeholder="Refund Reference">
                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="Refund reason">
                    <button type="submit" class="btn btn-outline-danger btn-sm">Process Refund</button>
                </form>
            </div>
            @endcan
        @endif

        @if($invoice->netCollected() <= 0 && $invoice->status !== 'void')
            @can('invoices.manage')
            <div class="mc-card p-4">
                <form method="POST" action="{{ route('billing.invoices.void', $invoice) }}">
                    @csrf
                    @method('PATCH')
                    <input type="text" name="reason" class="form-control form-control-sm mb-2" placeholder="Void reason...">
                    <button type="submit" class="btn btn-outline-secondary btn-sm w-100">Void Unpaid Invoice</button>
                </form>
            </div>
            @endcan
        @endif
    </div>
</div>
@endsection
