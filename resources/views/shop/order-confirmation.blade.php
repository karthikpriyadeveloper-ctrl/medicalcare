@extends('layouts.app')

@section('title', 'Order Confirmed - Medicare Pharmacy')

@section('content')
<div class="container py-5" style="max-width: 800px;">
    <div class="mc-card p-4 p-md-5 text-center">
        <div class="mc-icon-box bg-success-subtle text-success rounded-circle mx-auto mb-3" style="width: 72px; height: 72px; font-size: 2rem;">
            <i class="bi bi-bag-check-fill"></i>
        </div>
        <h2 class="mb-1">Thank You! Order Received</h2>
        <p class="text-muted mb-4">Your order <strong>{{ $order->order_number }}</strong> has been recorded.</p>

        @if($order->requires_prescription)
            <div class="alert alert-info text-start mb-4">
                <i class="bi bi-file-earmark-medical me-2"></i>
                <strong>Prescription Status: {{ $order->prescription_status->label() }}</strong> — Our pharmacist team will review your uploaded prescription prior to dispatch.
            </div>
        @endif

        <div class="bg-light border rounded-4 p-4 text-start mb-4">
            <div class="row g-3 mb-3">
                <div class="col-sm-4">
                    <div class="small text-muted">Order Number</div>
                    <div class="fw-bold">{{ $order->order_number }}</div>
                </div>
                <div class="col-sm-4">
                    <div class="small text-muted">Payment Method</div>
                    <div class="fw-semibold">{{ $order->payment_method->label() }}</div>
                </div>
                <div class="col-sm-4">
                    <div class="small text-muted">Payment Status</div>
                    <span class="badge {{ $order->payment_status->badgeClass() }}">{{ $order->payment_status->label() }}</span>
                </div>
            </div>
            <hr>
            @foreach($order->items as $item)
                <div class="d-flex justify-content-between small py-1">
                    <span>{{ $item->product_name }} &times; {{ $item->quantity }}</span>
                    <span class="fw-semibold">₹{{ number_format((float) $item->total_price, 2) }}</span>
                </div>
            @endforeach
            <hr>
            <div class="d-flex justify-content-between fw-bold fs-5 text-primary">
                <span>Total Amount</span>
                <span>₹{{ number_format((float) $order->total_amount, 2) }}</span>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-center gap-3">
            <a href="{{ route('patient.orders.show', $order) }}" class="btn mc-btn-primary">View Order Details</a>
            <a href="{{ route('shop.index') }}" class="btn btn-outline-primary rounded-3">Continue Shopping</a>
        </div>
    </div>
</div>
@endsection
