@extends('layouts.admin')

@section('title', 'Manage Products - Medicare Admin')
@section('page-title', 'Manage Medical Products')

@section('content')
<div class="mc-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <form action="{{ route('admin.products.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-auto">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Name or SKU...">
            </div>
            <div class="col-auto">
                <select name="category_id" class="form-select form-select-sm">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    @foreach(\App\Enums\ProductStatus::cases() as $st)
                        <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto d-flex gap-1">
                <button type="submit" class="btn btn-outline-primary btn-sm">Filter</button>
                @if(request()->hasAny(['search', 'category_id', 'status']))
                    <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                @endif
            </div>
        </form>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-tags me-1"></i> Manage Categories
            </a>
            <a href="{{ route('admin.products.create') }}" class="btn mc-btn-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i> Add Product
            </a>
        </div>
    </div>

    @if($categories->isEmpty())
        <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <span class="small"><i class="bi bi-exclamation-triangle me-2"></i>No product categories exist yet. Create at least one Category before adding Store Products.</span>
            <a href="{{ route('admin.categories.index') }}" class="btn btn-sm btn-warning">Create Category</a>
        </div>
    @endif

    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light">
                <tr>
                    <th>Product</th>
                    <th>SKU</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Rx</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $product)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" style="width: 42px; height: 42px; object-fit: contain;" class="border rounded bg-light p-1">
                                <div class="fw-bold">{{ $product->name }}</div>
                            </div>
                        </td>
                        <td class="small text-muted">{{ $product->sku }}</td>
                        <td class="small">{{ $product->category?->name }}</td>
                        <td>
                            <div class="fw-semibold">₹{{ number_format($product->effective_price, 2) }}</div>
                            @if($product->discount_percentage > 0)
                                <div class="small text-muted text-decoration-line-through">₹{{ number_format((float) $product->price, 2) }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="fw-bold {{ $product->stock_quantity <= 10 ? 'text-danger' : 'text-dark' }}">
                                {{ $product->stock_quantity }}
                            </span>
                        </td>
                        <td>
                            @if($product->requires_prescription)
                                <span class="badge bg-danger">Rx</span>
                            @else
                                <span class="badge bg-light text-muted border">OTC</span>
                            @endif
                        </td>
                        <td><span class="badge {{ $product->status->badgeClass() }}">{{ $product->status->label() }}</span></td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                <form action="{{ route('admin.products.destroy', $product) }}" method="POST" onsubmit="return confirm('Delete this product?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No products found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $products->links() }}</div>
</div>
@endsection
