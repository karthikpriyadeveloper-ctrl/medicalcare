<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice #{{ $order->order_number }} - {{ $clinicSettings['clinic_name'] ?? 'Medicare Clinic & Pharmacy' }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f6f9fc; color: #1e293b; }
        .invoice-sheet { max-width: 860px; margin: 2rem auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 1rem; padding: 2.5rem; }
        @media print {
            body { background: #fff; }
            .invoice-sheet { margin: 0; border: none; border-radius: 0; padding: 0; box-shadow: none !important; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
<div class="container py-3">
    <div class="d-flex justify-content-between align-items-center mb-3 no-print" style="max-width: 860px; margin: 0 auto;">
        <a href="{{ auth()->user()?->isAdmin() ? route('admin.orders.show', $order) : route('patient.orders.show', $order) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Order
        </a>
        <button type="button" onclick="window.print()" class="btn btn-primary btn-sm">
            <i class="bi bi-printer me-1"></i> Print / Save PDF
        </button>
    </div>

    <div class="invoice-sheet shadow-sm">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 border-bottom pb-4 mb-4">
            <div class="d-flex align-items-start gap-3">
                @if(! empty($clinicSettings['clinic_logo']))
                    <img src="{{ $clinicSettings['clinic_logo'] }}" alt="{{ $clinicSettings['clinic_name'] ?? 'Clinic' }} Logo" style="width: 56px; height: 56px; object-fit: contain;" class="rounded-3 border p-1 bg-white">
                @endif
                <div>
                    <h3 class="fw-bold text-primary mb-1">{{ $clinicSettings['clinic_name'] ?? 'Medicare Clinic & Pharmacy' }}</h3>
                    <div class="small text-muted">{{ $clinicSettings['clinic_address'] ?? '120 Healthcare Avenue, Indiranagar, Bengaluru' }}</div>
                    <div class="small text-muted">{{ $clinicSettings['clinic_phone'] ?? '+91 80 4123 8900' }} &bull; {{ $clinicSettings['clinic_email'] ?? 'care@medicareclinic.com' }}</div>
                </div>
            </div>
            <div class="text-md-end">
                <div class="text-uppercase small fw-bold text-muted">Tax Invoice</div>
                <h5 class="fw-bold mb-1">#{{ $order->order_number }}</h5>
                <div class="small text-muted">Date: {{ $order->created_at->format('d M Y, h:i A') }}</div>
                <div class="mt-1">
                    <span class="badge {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span>
                    <span class="badge {{ $order->payment_status->badgeClass() }}">{{ $order->payment_status->label() }}</span>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-6">
                <div class="text-uppercase small fw-bold text-muted mb-1">Billed &amp; Shipped To</div>
                <div class="fw-bold">{{ $order->shipping_name }}</div>
                <div class="small text-secondary">{{ $order->shipping_address }}</div>
                <div class="small text-secondary">{{ $order->shipping_city }}, {{ $order->shipping_state }} - {{ $order->shipping_postal_code }}</div>
                <div class="small text-secondary">Phone: {{ $order->shipping_phone }} | Email: {{ $order->shipping_email }}</div>
            </div>
            <div class="col-md-6 text-md-end">
                <div class="text-uppercase small fw-bold text-muted mb-1">Payment &amp; Rx Details</div>
                <div class="small"><strong>Payment Method:</strong> {{ $order->payment_method->label() }}</div>
                @if($order->payment?->transaction_id)
                    <div class="small"><strong>Transaction ID:</strong> {{ $order->payment->transaction_id }}</div>
                @endif
                @if($order->payment?->paid_at)
                    <div class="small"><strong>Paid On:</strong> {{ $order->payment->paid_at->format('d M Y, h:i A') }}</div>
                @endif
                @if($order->requires_prescription)
                    <div class="small"><strong>Rx Verification:</strong> {{ $order->prescription_status->label() }} ({{ $order->prescription_reference }})</div>
                @endif
            </div>
        </div>

        <div class="table-responsive mb-4">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Product</th>
                        <th>SKU</th>
                        <th class="text-end">Unit Price</th>
                        <th class="text-center">Qty</th>
                        <th class="text-end">Line Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $idx => $item)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td>
                                <div class="fw-semibold">{{ $item->product_name }}</div>
                                @if($item->requires_prescription)
                                    <span class="small text-danger fw-semibold">Prescription Required (Rx)</span>
                                @endif
                            </td>
                            <td class="small text-muted">{{ $item->product_sku }}</td>
                            <td class="text-end">₹{{ number_format((float) $item->unit_price, 2) }}</td>
                            <td class="text-center">{{ $item->quantity }}</td>
                            <td class="text-end fw-semibold">₹{{ number_format((float) $item->total_price, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="row justify-content-end">
            <div class="col-md-5">
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <td class="text-muted">Subtotal</td>
                        <td class="text-end">₹{{ number_format((float) $order->subtotal, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Shipping</td>
                        <td class="text-end">{{ (float) $order->shipping_cost > 0 ? '₹' . number_format((float) $order->shipping_cost, 2) : 'FREE' }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Tax (GST)</td>
                        <td class="text-end">₹{{ number_format((float) $order->tax_amount, 2) }}</td>
                    </tr>
                    <tr class="border-top fs-5 fw-bold text-primary">
                        <td class="pt-2">Grand Total</td>
                        <td class="text-end pt-2">₹{{ number_format((float) $order->total_amount, 2) }}</td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="border-top mt-4 pt-3 small text-muted text-center">
            This is a computer-generated invoice from {{ $clinicSettings['clinic_name'] ?? 'Medicare Clinic & Pharmacy' }}. Thank you for trusting us with your healthcare needs.
        </div>
    </div>
</div>
</body>
</html>
