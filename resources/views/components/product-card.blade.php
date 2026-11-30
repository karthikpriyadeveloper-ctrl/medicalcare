@props(['product'])

<div class="mc-card mc-card-hover h-100 d-flex flex-column position-relative">
    @if($product->requires_prescription)
        <span class="badge bg-danger position-absolute top-0 start-0 m-3 rounded-pill shadow-sm">
            <i class="bi bi-file-earmark-medical me-1"></i> Rx Required
        </span>
    @endif
    @if($product->discount_percentage > 0)
        <span class="badge bg-success position-absolute top-0 end-0 m-3 rounded-pill shadow-sm">
            -{{ $product->discount_percentage }}%
        </span>
    @endif

    <a href="{{ route('shop.show', $product->slug) }}" class="text-decoration-none">
        <img src="{{ $product->image_url }}"
             alt="{{ $product->name }}"
             loading="lazy"
             onerror="this.onerror=null;this.src='{{ asset('images/product-placeholder.svg') }}';"
             class="mc-product-img">
    </a>

    <div class="p-4 d-flex flex-column flex-grow-1">
        <div class="small text-primary fw-semibold mb-1">{{ $product->category?->name }}</div>
        <h6 class="mb-2">
            <a href="{{ route('shop.show', $product->slug) }}" class="text-decoration-none text-dark">
                {{ $product->name }}
            </a>
        </h6>
        <p class="small text-muted mb-3 flex-grow-1">{{ Str::limit($product->short_description, 75) }}</p>

        <div class="d-flex align-items-baseline gap-2 mb-3">
            <span class="fs-5 fw-bold text-primary">₹{{ number_format($product->effective_price, 2) }}</span>
            @if($product->discount_percentage > 0)
                <span class="small text-muted text-decoration-line-through">₹{{ number_format((float) $product->price, 2) }}</span>
            @endif
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('shop.show', $product->slug) }}" class="btn btn-outline-secondary btn-sm rounded-3">
                Details
            </a>
            @if($product->isInStock())
                <form action="{{ route('cart.add') }}" method="POST" class="flex-grow-1">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit" class="btn mc-btn-primary btn-sm w-100">
                        <i class="bi bi-cart-plus me-1"></i> Add to Cart
                    </button>
                </form>
            @else
                <button type="button" class="btn btn-secondary btn-sm flex-grow-1" disabled>Out of Stock</button>
            @endif
        </div>
    </div>
</div>
