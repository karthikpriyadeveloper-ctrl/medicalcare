@extends('layouts.app')

@section('title', 'Pharmacy & Medical Store - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic'))

@section('content')
<x-page-header
    title="Medicare Pharmacy & Medical Store"
    subtitle="Genuine medical equipment, diagnostic devices, first aid kits, mobility aids & Rx pharmacy supplies."
    :breadcrumbs="['Pharmacy Store' => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        <div class="row g-4">
            <!-- Sidebar Filters -->
            <div class="col-lg-3">
                <div class="mc-card p-4 sticky-lg-top" style="top: 84px;">
                    <h5 class="mb-3"><i class="bi bi-funnel text-primary me-2"></i>Filter Products</h5>
                    <form action="{{ route('shop.index') }}" method="GET">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Search</label>
                            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Product name or SKU...">
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Category</label>
                            <select name="category" class="form-select form-select-sm">
                                <option value="">All Categories</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>
                                        {{ $category->name }} ({{ $category->products_count }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Min ₹</label>
                                <input type="number" name="min_price" min="0" value="{{ request('min_price') }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Max ₹</label>
                                <input type="number" name="max_price" min="0" value="{{ request('max_price') }}" class="form-control form-control-sm">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Prescription Type</label>
                            <select name="rx" class="form-select form-select-sm">
                                <option value="">All Products</option>
                                <option value="otc" @selected(request('rx') === 'otc')>Over-the-Counter (No Rx)</option>
                                <option value="required" @selected(request('rx') === 'required')>Prescription Only (Rx)</option>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Sort By</label>
                            <select name="sort" class="form-select form-select-sm">
                                <option value="">Featured</option>
                                <option value="price_asc" @selected(request('sort') === 'price_asc')>Price: Low to High</option>
                                <option value="price_desc" @selected(request('sort') === 'price_desc')>Price: High to Low</option>
                                <option value="name_asc" @selected(request('sort') === 'name_asc')>Name: A to Z</option>
                            </select>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn mc-btn-primary btn-sm">Apply Filters</button>
                            @if(request()->hasAny(['search', 'category', 'min_price', 'max_price', 'rx', 'sort']))
                                <a href="{{ route('shop.index') }}" class="btn btn-outline-secondary btn-sm">Reset Filters</a>
                            @endif
                        </div>
                    </form>
                </div>
            </div>

            <!-- Product Grid -->
            <div class="col-lg-9">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="small text-muted">Showing {{ $products->firstItem() ?? 0 }} - {{ $products->lastItem() ?? 0 }} of {{ $products->total() }} products</div>
                    <a href="{{ route('cart.index') }}" class="btn btn-outline-primary btn-sm rounded-3">
                        <i class="bi bi-cart3 me-1"></i> View Cart ({{ $globalCartCount ?? 0 }})
                    </a>
                </div>

                @if($products->isEmpty())
                    <div class="mc-card p-5 text-center">
                        <i class="bi bi-box-seam fs-1 text-muted mb-2 d-block"></i>
                        <h5>No Medical Products Found</h5>
                        <p class="text-muted mb-3">Try clearing your search or price filters.</p>
                        <a href="{{ route('shop.index') }}" class="btn btn-outline-primary btn-sm">View All Products</a>
                    </div>
                @else
                    <div class="row g-4">
                        @foreach($products as $product)
                            <div class="col-sm-6 col-xl-4">
                                <x-product-card :product="$product" />
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-4 d-flex justify-content-center">
                        {{ $products->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
