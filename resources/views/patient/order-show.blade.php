@extends('layouts.dashboard')

@section('title', 'Order ' . $order->order_number . ' - Medicare Clinic')

@section('dashboard-content')
<div class="mc-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
        <div>
            <h4 class="mb-1">Order #{{ $order->order_number }}</h4>
            <div class="small text-muted">Placed on {{ $order->created_at->format('d M Y, h:i A') }}</div>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="badge {{ $order->status->badgeClass() }} px-3 py-2">{{ $order->status->label() }}</span>
            <span class="badge {{ $order->payment_status->badgeClass() }} px-3 py-2">{{ $order->payment_status->label() }}</span>
            <a href="{{ route('patient.orders.invoice', $order) }}" target="_blank" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-printer me-1"></i> Invoice
            </a>
            @if(
                $order->status !== \App\Enums\OrderStatus::Cancelled
                && $order->payment_method === \App\Enums\PaymentMethod::Razorpay
                && $order->payment_status !== \App\Enums\PaymentStatus::Paid
            )
                <a href="{{ route('payment.razorpay', $order) }}" class="btn mc-btn-primary btn-sm">Complete Payment</a>
            @endif
            @can('cancel', $order)
                <form action="{{ route('patient.orders.cancel', $order) }}" method="POST" onsubmit="return confirm('Cancel this order?');">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-outline-danger btn-sm">Cancel Order</button>
                </form>
            @endcan
        </div>
    </div>

    @if($order->requires_prescription)
        <div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="fw-bold"><i class="bi bi-file-earmark-medical me-1"></i> Prescription Verification: {{ $order->prescription_status->label() }}</div>
                <div class="small">Prescriber Reference: {{ $order->prescription_reference }}</div>
                @if($order->prescription_notes)
                    <div class="small text-muted mt-1">Pharmacist Note: {{ $order->prescription_notes }}</div>
                @endif
            </div>
            @if($order->prescription_file)
                <a href="{{ route('patient.orders.prescription', $order) }}" data-no-loader class="btn btn-sm btn-outline-dark">
                    <i class="bi bi-download me-1"></i> Download Uploaded Rx
                </a>
            @endif
        </div>
    @endif

    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <h6 class="text-muted text-uppercase small">Shipping Address</h6>
            <div class="fw-bold">{{ $order->shipping_name }}</div>
            <div class="small text-secondary">{{ $order->shipping_address }}</div>
            <div class="small text-secondary">{{ $order->shipping_city }}, {{ $order->shipping_state }} - {{ $order->shipping_postal_code }}</div>
            <div class="small text-secondary">Phone: {{ $order->shipping_phone }}</div>
            @if($order->notes)
                <div class="small text-muted mt-2"><strong>Delivery Notes:</strong> {{ $order->notes }}</div>
            @endif
        </div>
        <div class="col-md-6">
            <h6 class="text-muted text-uppercase small">Payment Summary</h6>
            <div class="small"><strong>Method:</strong> {{ $order->payment_method->label() }}</div>
            @if($order->payment?->transaction_id)
                <div class="small"><strong>Transaction ID:</strong> {{ $order->payment->transaction_id }}</div>
            @endif
            <div class="small"><strong>Subtotal:</strong> ₹{{ number_format((float) $order->subtotal, 2) }}</div>
            <div class="small"><strong>Shipping:</strong> ₹{{ number_format((float) $order->shipping_cost, 2) }}</div>
            <div class="small"><strong>Tax:</strong> ₹{{ number_format((float) $order->tax_amount, 2) }}</div>
            <div class="fs-5 fw-bold text-primary mt-1">Total: ₹{{ number_format((float) $order->total_amount, 2) }}</div>
        </div>
    </div>

    <h6>Ordered Items</h6>
    <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Product</th>
                    <th>SKU</th>
                    <th>Unit Price</th>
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
                                <span class="badge bg-danger-subtle text-danger-emphasis small">Rx Required</span>
                            @endif
                        </td>
                        <td class="small text-muted">{{ $item->product_sku }}</td>
                        <td>₹{{ number_format((float) $item->unit_price, 2) }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td class="text-end fw-semibold">₹{{ number_format((float) $item->total_price, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<a href="{{ route('patient.orders') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to My Orders</a>
@endsection
