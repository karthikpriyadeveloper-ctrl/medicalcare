@extends('layouts.admin')

@section('title', 'Order ' . $order->order_number . ' - Medicare Admin')
@section('page-title', 'Manage Order #' . $order->order_number)

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="mc-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
                <div>
                    <h5 class="mb-0">Order Items</h5>
                    <div class="small text-muted">Placed on {{ $order->created_at->format('d M Y, h:i A') }}</div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-printer me-1"></i> Print Invoice
                    </a>
                    <span class="badge {{ $order->status->badgeClass() }} px-3 py-2">{{ $order->status->label() }}</span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Product</th>
                            <th>SKU</th>
                            <th>Price</th>
                            <th>Qty</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $item->product_name }}</div>
                                    @if($item->requires_prescription)
                                        <span class="badge bg-danger-subtle text-danger-emphasis">Rx Required</span>
                                    @endif
                                </td>
                                <td class="small">{{ $item->product_sku }}</td>
                                <td>₹{{ number_format((float) $item->unit_price, 2) }}</td>
                                <td>{{ $item->quantity }}</td>
                                <td class="text-end fw-semibold">₹{{ number_format((float) $item->total_price, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if($order->requires_prescription)
            <div class="mc-card p-4 border-warning">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0"><i class="bi bi-file-earmark-medical text-danger me-2"></i>Prescription Verification</h5>
                    <span class="badge {{ $order->prescription_status->badgeClass() }}">{{ $order->prescription_status->label() }}</span>
                </div>
                <p class="small mb-2"><strong>Prescriber Reference:</strong> {{ $order->prescription_reference }}</p>
                @if($order->prescription_file)
                    <a href="{{ route('admin.orders.prescription.download', $order) }}" data-no-loader class="btn btn-sm btn-outline-dark mb-3">
                        <i class="bi bi-download me-1"></i> Download Uploaded Prescription
                    </a>
                @endif

                <form action="{{ route('admin.orders.prescription.verify', $order) }}" method="POST" class="row g-2">
                    @csrf
                    @method('PATCH')
                    <div class="col-md-4">
                        <select name="prescription_status" class="form-select form-select-sm" required>
                            <option value="verified" @selected($order->prescription_status === \App\Enums\PrescriptionStatus::Verified)>Verify & Approve</option>
                            <option value="rejected" @selected($order->prescription_status === \App\Enums\PrescriptionStatus::Rejected)>Reject Prescription</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <input type="text" name="prescription_notes" value="{{ $order->prescription_notes }}" class="form-control form-control-sm" placeholder="Pharmacist verification notes...">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-sm mc-btn-primary w-100">Update Rx</button>
                    </div>
                </form>
            </div>
        @endif
    </div>

    <div class="col-lg-4">
        <div class="mc-card p-4 mb-4">
            <h5 class="mb-3">Update Order Status</h5>
            @if($order->status === \App\Enums\OrderStatus::Cancelled)
                <div class="alert alert-secondary small mb-0">
                    This order is cancelled and its product stock has been restored. Cancelled orders cannot be reopened.
                </div>
            @else
                <form action="{{ route('admin.orders.status', $order) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <select name="status" class="form-select mb-3">
                        @foreach(\App\Enums\OrderStatus::cases() as $st)
                            <option value="{{ $st->value }}" @selected($order->status === $st)>{{ $st->label() }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn mc-btn-primary w-100">Save Status</button>
                </form>
            @endif
        </div>

        <div class="mc-card p-4 mb-4">
            <h5 class="mb-3">Payment Details</h5>
            <div class="small d-grid gap-2">
                <div class="d-flex justify-content-between">
                    <span class="text-muted">Method:</span>
                    <span class="fw-semibold">{{ $order->payment_method->label() }}</span>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted">Payment Status:</span>
                    <span class="badge {{ $order->payment_status->badgeClass() }}">{{ $order->payment_status->label() }}</span>
                </div>
                @if($order->payment?->transaction_id)
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Transaction ID:</span>
                        <span class="fw-semibold text-break text-end">{{ $order->payment->transaction_id }}</span>
                    </div>
                @endif
                @if($order->payment?->paid_at)
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Paid At:</span>
                        <span>{{ $order->payment->paid_at->format('d M Y, h:i A') }}</span>
                    </div>
                @endif
            </div>
        </div>

        <div class="mc-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Customer &amp; Totals</h5>
                @if($order->user?->isPatient())
                    <a href="{{ route('admin.patients.show', $order->user) }}" class="btn btn-sm btn-outline-primary">View Patient</a>
                @endif
            </div>
            <div class="small d-grid gap-1 mb-3">
                <div class="fw-bold">{{ $order->shipping_name }}</div>
                <div>{{ $order->shipping_email }}</div>
                <div>{{ $order->shipping_phone }}</div>
                <div class="text-muted">{{ $order->shipping_address }}, {{ $order->shipping_city }}, {{ $order->shipping_state }} - {{ $order->shipping_postal_code }}</div>
                @if($order->notes)
                    <div class="mt-2 p-2 rounded bg-light border"><strong>Order Notes:</strong> {{ $order->notes }}</div>
                @endif
            </div>
            <hr>
            <div class="small d-grid gap-1">
                <div class="d-flex justify-content-between"><span>Subtotal:</span><span>₹{{ number_format((float) $order->subtotal, 2) }}</span></div>
                <div class="d-flex justify-content-between"><span>Shipping:</span><span>₹{{ number_format((float) $order->shipping_cost, 2) }}</span></div>
                <div class="d-flex justify-content-between"><span>Tax:</span><span>₹{{ number_format((float) $order->tax_amount, 2) }}</span></div>
                <div class="d-flex justify-content-between fw-bold fs-6 text-primary mt-1"><span>Total:</span><span>₹{{ number_format((float) $order->total_amount, 2) }}</span></div>
            </div>
        </div>
    </div>
</div>
@endsection
