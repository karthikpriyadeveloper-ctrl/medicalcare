@extends('layouts.app')

@section('title', 'Shopping Cart - Medicare Pharmacy')

@section('content')
<x-page-header
    title="Your Shopping Cart"
    subtitle="Review your medical supplies and proceed securely to checkout."
    :breadcrumbs="['Pharmacy Store' => route('shop.index'), 'Cart' => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        @if($cart->items->isEmpty())
            <div class="mc-card p-5 text-center">
                <i class="bi bi-cart-x fs-1 text-muted mb-3 d-block"></i>
                <h4>Your Cart is Empty</h4>
                <p class="text-muted mb-4">Explore our medical equipment, diagnostic kits, and certified pharmacy products.</p>
                <a href="{{ route('shop.index') }}" class="btn mc-btn-primary">Browse Pharmacy Store</a>
            </div>
        @else
            @if($totals['requires_prescription'])
                <div class="alert alert-warning mb-4">
                    <i class="bi bi-file-earmark-medical-fill me-2"></i>
                    <strong>Prescription Verification Required:</strong> One or more items in your cart require a valid physician prescription upload during checkout.
                </div>
            @endif

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="mc-card p-4">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Product</th>
                                        <th>Price</th>
                                        <th style="width: 150px;">Quantity</th>
                                        <th>Subtotal</th>
                                        <th class="text-end">Remove</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($cart->items as $item)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-3">
                                                    <img src="{{ $item->product->image_url }}" alt="{{ $item->product->name }}" style="width: 56px; height: 56px; object-fit: contain;" class="border rounded-3 bg-light p-1">
                                                    <div>
                                                        <a href="{{ route('shop.show', $item->product->slug) }}" class="fw-bold text-decoration-none text-dark">{{ $item->product->name }}</a>
                                                        <div class="small text-muted">SKU: {{ $item->product->sku }}</div>
                                                        @if($item->product->requires_prescription)
                                                            <span class="badge bg-danger-subtle text-danger-emphasis small">Rx Required</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </td>
                                            <td>₹{{ number_format($item->product->effective_price, 2) }}</td>
                                            <td>
                                                <form action="{{ route('cart.update', $item) }}" method="POST" class="d-flex gap-1">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="{{ $item->product->stock_quantity }}" class="form-control form-control-sm text-center">
                                                    <button type="submit" class="btn btn-outline-primary btn-sm">Update</button>
                                                </form>
                                            </td>
                                            <td class="fw-bold">₹{{ number_format($item->line_total, 2) }}</td>
                                            <td class="text-end">
                                                <form action="{{ route('cart.remove', $item) }}" method="POST">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Remove item">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="mc-card p-4">
                        <h5 class="mb-3">Order Summary</h5>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Subtotal ({{ $totals['item_count'] }} items)</span>
                            <span class="fw-semibold">₹{{ number_format($totals['subtotal'], 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Shipping</span>
                            <span class="fw-semibold">{{ $totals['shipping'] > 0 ? '₹' . number_format($totals['shipping'], 2) : 'FREE' }}</span>
                        </div>
                        <div class="d-flex justify-content-between small mb-3">
                            <span class="text-muted">Estimated Tax (GST)</span>
                            <span class="fw-semibold">₹{{ number_format($totals['tax'], 2) }}</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fs-5 fw-bold text-primary mb-4">
                            <span>Total</span>
                            <span>₹{{ number_format($totals['total'], 2) }}</span>
                        </div>
                        <a href="{{ route('checkout.index') }}" class="btn mc-btn-primary w-100 py-2 mb-2">
                            Proceed to Checkout <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                        <a href="{{ route('shop.index') }}" class="btn btn-outline-secondary w-100 btn-sm">Continue Shopping</a>
                    </div>
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
