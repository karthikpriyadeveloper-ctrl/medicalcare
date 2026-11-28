@extends('layouts.app')

@section('title', $product->name . ' - Medicare Pharmacy')

@section('content')
<x-page-header
    :title="$product->name"
    :subtitle="$product->category?->name . ' • SKU: ' . $product->sku"
    :breadcrumbs="['Pharmacy Store' => route('shop.index'), $product->name => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        <div class="mc-card p-4 p-md-5 mb-5">
            <div class="row g-5 align-items-center">
                <div class="col-lg-5">
                    <div class="border rounded-4 bg-light p-4 text-center">
                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="img-fluid" style="max-height: 360px; object-fit: contain;">
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <span class="badge bg-primary-subtle text-primary-emphasis px-3 py-2">{{ $product->category?->name }}</span>
                        @if($product->requires_prescription)
                            <span class="badge bg-danger px-3 py-2"><i class="bi bi-file-earmark-medical me-1"></i> Prescription Required (Rx)</span>
                        @endif
                        @if($product->isInStock())
                            <span class="badge bg-success-subtle text-success-emphasis px-3 py-2">In Stock ({{ $product->stock_quantity }} available)</span>
                        @else
                            <span class="badge bg-danger-subtle text-danger-emphasis px-3 py-2">Out of Stock</span>
                        @endif
                    </div>

                    <h2 class="mb-2">{{ $product->name }}</h2>
                    <div class="small text-muted mb-3">
                        SKU: <strong>{{ $product->sku }}</strong>
                        @if($product->manufacturer)
                            &nbsp;&bull;&nbsp; Manufacturer: <strong>{{ $product->manufacturer }}</strong>
                        @endif
                    </div>

                    <div class="d-flex align-items-baseline gap-3 mb-4">
                        <span class="display-6 fw-bold text-primary">₹{{ number_format($product->effective_price, 2) }}</span>
                        @if($product->discount_percentage > 0)
                            <span class="fs-5 text-muted text-decoration-line-through">₹{{ number_format((float) $product->price, 2) }}</span>
                            <span class="badge bg-success">Save {{ $product->discount_percentage }}%</span>
                        @endif
                    </div>

                    @if($product->requires_prescription)
                        <div class="alert alert-warning border-warning mb-4">
                            <div class="fw-bold"><i class="bi bi-shield-exclamation me-1"></i> Mandatory Prescription Verification</div>
                            <div class="small">This product is a restricted medicine. At checkout, you must upload a valid physician prescription and provide the prescriber's details before the order can be completed or dispatched.</div>
                        </div>
                    @endif

                    <p class="text-secondary mb-4" style="white-space: pre-line;">{{ $product->description }}</p>

                    @if($product->isInStock())
                        <form action="{{ route('cart.add') }}" method="POST" class="d-flex flex-wrap gap-3 align-items-center">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                            <div style="width: 110px;">
                                <input type="number" name="quantity" value="1" min="1" max="{{ $product->stock_quantity }}" class="form-control form-control-lg text-center">
                            </div>
                            <button type="submit" class="btn mc-btn-primary btn-lg px-4">
                                <i class="bi bi-cart-plus me-2"></i>Add to Cart
                            </button>
                            <a href="{{ route('cart.index') }}" class="btn btn-outline-primary btn-lg rounded-3">View Cart</a>
                        </form>
                    @else
                        <button type="button" class="btn btn-secondary btn-lg" disabled>Currently Out of Stock</button>
                    @endif
                </div>
            </div>
        </div>

        @if($relatedProducts->isNotEmpty())
            <h4 class="mb-4">Related Products</h4>
            <div class="row g-4">
                @foreach($relatedProducts as $related)
                    <div class="col-sm-6 col-lg-3">
                        <x-product-card :product="$related" />
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
