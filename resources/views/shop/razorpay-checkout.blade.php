@extends('layouts.app')

@section('title', 'Razorpay Test Payment - Medicare Pharmacy')

@section('content')
<div class="container py-5" style="max-width: 680px;">
    <div class="mc-card p-4 p-md-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="mb-0"><i class="bi bi-credit-card-2-front text-primary me-2"></i>Razorpay Checkout</h4>
            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2 text-uppercase">
                {{ $razorpayMode }} Mode
            </span>
        </div>

        <p class="small text-muted mb-4">
            Complete payment for order <strong>{{ $order->order_number }}</strong>. Card numbers and sensitive credentials are handled strictly by Razorpay and never stored on our servers.
        </p>

        <div class="bg-light border rounded-4 p-4 mb-4">
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted">Gateway Order ID</span>
                <span class="fw-semibold">{{ $gatewayOrder['id'] }}</span>
            </div>
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted">Patient / Customer</span>
                <span class="fw-semibold">{{ $order->shipping_name }}</span>
            </div>
            <div class="d-flex justify-content-between fs-4 fw-bold text-primary border-top pt-2 mt-2">
                <span>Amount Payable</span>
                <span>₹{{ number_format((float) $order->total_amount, 2) }}</span>
            </div>
        </div>

        @if(! $gatewayOrder['is_simulated'])
            <button id="rzpPayBtn" type="button" class="btn mc-btn-primary w-100 py-2 mb-3">
                <i class="bi bi-shield-lock me-2"></i>Pay ₹{{ number_format((float) $order->total_amount, 2) }} with Razorpay
            </button>
        @else
            <div class="alert alert-info small">
                <i class="bi bi-info-circle me-1"></i>
                Razorpay API keys are currently not configured in <code>.env</code> (<code>RAZORPAY_KEY_ID</code> / <code>RAZORPAY_KEY_SECRET</code>). You can simulate a verified test payment below.
            </div>
        @endif

        <form id="razorpayVerifyForm" action="{{ route('payment.razorpay.verify', $order) }}" method="POST" class="mb-3">
            @csrf
            <input type="hidden" name="razorpay_order_id" id="razorpay_order_id" value="{{ $gatewayOrder['id'] }}">
            <input type="hidden" name="razorpay_payment_id" id="razorpay_payment_id" value="{{ $demoPaymentId }}">
            <input type="hidden" name="razorpay_signature" id="razorpay_signature" value="{{ $demoSignature }}">
            @if($gatewayOrder['is_simulated'])
                <button type="submit" class="btn mc-btn-primary w-100 py-2">
                    <i class="bi bi-check-circle me-2"></i>Simulate Successful Razorpay Test Payment
                </button>
            @endif
        </form>

        <form action="{{ route('payment.razorpay.failed', $order) }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-outline-danger w-100 btn-sm">Cancel / Simulate Failed Payment</button>
        </form>
    </div>
</div>

@if(! $gatewayOrder['is_simulated'])
    @push('scripts')
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
        document.getElementById('rzpPayBtn')?.addEventListener('click', function () {
            const options = {
                key: "{{ $razorpayKeyId }}",
                amount: "{{ $gatewayOrder['amount_paise'] }}",
                currency: "INR",
                name: "{{ $clinicSettings['clinic_name'] ?? 'Medicare Clinic' }}",
                description: "Pharmacy Order {{ $order->order_number }}",
                order_id: "{{ $gatewayOrder['id'] }}",
                handler: function (response) {
                    document.getElementById('razorpay_order_id').value = response.razorpay_order_id;
                    document.getElementById('razorpay_payment_id').value = response.razorpay_payment_id;
                    document.getElementById('razorpay_signature').value = response.razorpay_signature;
                    document.getElementById('razorpayVerifyForm').submit();
                },
                prefill: {
                    name: "{{ $order->shipping_name }}",
                    email: "{{ $order->shipping_email }}",
                    contact: "{{ $order->shipping_phone }}"
                },
                theme: { color: "#0b63ce" }
            };
            const rzp = new Razorpay(options);
            rzp.open();
        });
    </script>
    @endpush
@endif
@endsection
