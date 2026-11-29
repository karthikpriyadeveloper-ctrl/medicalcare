@extends('layouts.admin')

@section('title', ($product->exists ? 'Edit Product' : 'Add Product') . ' - Medicare Admin')
@section('page-title', $product->exists ? 'Edit Product' : 'Add New Medical Product')

@section('content')
<div class="mc-card p-4" style="max-width: 920px;">
    @if($categories->isEmpty())
        <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div><i class="bi bi-exclamation-triangle me-2"></i><strong>Prerequisite Missing:</strong> At least one Product Category is required before creating a Store Product.</div>
            <a href="{{ route('admin.categories.index') }}" class="btn btn-sm btn-warning">Create Category First</a>
        </div>
    @endif
    <form action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @if($product->exists) @method('PUT') @endif

        <div class="row g-3">
            <div class="col-md-7">
                <label class="form-label fw-semibold">Product Name <span class="text-danger">*</span></label>
                <input type="text" name="name" value="{{ old('name', $product->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-5">
                <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                <select name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                    <option value="">-- Select Category --</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">SKU <span class="text-danger">*</span></label>
                <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" class="form-control @error('sku') is-invalid @enderror" required>
                @error('sku') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Manufacturer</label>
                <input type="text" name="manufacturer" value="{{ old('manufacturer', $product->manufacturer) }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                <select name="status" class="form-select" required>
                    @foreach(\App\Enums\ProductStatus::cases() as $st)
                        <option value="{{ $st->value }}" @selected(old('status', $product->status?->value) === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Price (₹) <span class="text-danger">*</span></label>
                <input type="number" step="0.01" min="0" name="price" value="{{ old('price', $product->price) }}" class="form-control @error('price') is-invalid @enderror" required>
                @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Discount Price (₹)</label>
                <input type="number" step="0.01" min="0" name="discount_price" value="{{ old('discount_price', $product->discount_price) }}" class="form-control @error('discount_price') is-invalid @enderror">
                @error('discount_price') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Stock Quantity <span class="text-danger">*</span></label>
                <input type="number" min="0" name="stock_quantity" value="{{ old('stock_quantity', $product->stock_quantity ?? 0) }}" class="form-control @error('stock_quantity') is-invalid @enderror" required>
                @error('stock_quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Product Image</label>
                <input type="file" name="image" accept="image/*" class="form-control @error('image') is-invalid @enderror">
                @error('image') <div class="invalid-feedback">{{ $message }}</div> @enderror
                @if($product->exists && $product->image)
                    <div class="mt-2 d-flex align-items-center gap-2">
                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" style="width: 48px; height: 48px; object-fit: contain;" class="rounded border bg-light p-1">
                        <span class="small text-muted">Current product image</span>
                    </div>
                @endif
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Short Description</label>
                <input type="text" name="short_description" value="{{ old('short_description', $product->short_description) }}" class="form-control">
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Full Description <span class="text-danger">*</span></label>
                <textarea name="description" rows="4" class="form-control @error('description') is-invalid @enderror" required>{{ old('description', $product->description) }}</textarea>
                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12 d-flex flex-wrap gap-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="requires_prescription" value="1" id="prodRx" @checked(old('requires_prescription', $product->requires_prescription))>
                    <label class="form-check-label fw-semibold text-danger" for="prodRx">Requires Prescription (Rx Only)</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="prodFeatured" @checked(old('is_featured', $product->is_featured))>
                    <label class="form-check-label fw-semibold" for="prodFeatured">Featured Product</label>
                </div>
            </div>
            <div class="col-12 mt-3 d-flex gap-2">
                <button type="submit" class="btn mc-btn-primary px-4">{{ $product->exists ? 'Update Product' : 'Save Product' }}</button>
                <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </div>
    </form>
</div>
@endsection
