@extends('layouts.admin')

@section('title', 'Manage Categories - Medicare Admin')
@section('page-title', 'Manage Product Categories')

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="mc-card p-4">
            <h5 class="mb-3">Product Categories</h5>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Name</th>
                            <th>Products</th>
                            <th>Order</th>
                            <th>Active</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($categories as $category)
                            <tr>
                                <td colspan="3">
                                    <form action="{{ route('admin.categories.update', $category) }}" method="POST" class="row g-2 align-items-center">
                                        @csrf
                                        @method('PUT')
                                        <div class="col-md-4">
                                            <input type="text" name="name" value="{{ $category->name }}" class="form-control form-control-sm" placeholder="Category Name" required>
                                        </div>
                                        <div class="col-md-3">
                                            <input type="text" name="icon" value="{{ $category->icon }}" class="form-control form-control-sm" placeholder="bi-capsule">
                                        </div>
                                        <div class="col-md-2">
                                            <input type="number" name="sort_order" min="0" value="{{ $category->sort_order }}" class="form-control form-control-sm" title="Sort Order">
                                        </div>
                                        <div class="col-md-3 d-flex align-items-center gap-2">
                                            <input type="hidden" name="is_active" value="0">
                                            <input type="checkbox" name="is_active" value="1" class="form-check-input" title="Active" @checked($category->is_active)>
                                            <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                                            <span class="badge bg-light text-dark border">{{ $category->products_count }} items</span>
                                        </div>
                                        <div class="col-12">
                                            <input type="text" name="description" value="{{ $category->description }}" class="form-control form-control-sm" placeholder="Category description (optional)">
                                        </div>
                                    </form>
                                </td>
                                <td>
                                    <span class="badge {{ $category->is_active ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}">
                                        {{ $category->is_active ? 'Yes' : 'No' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" onsubmit="return confirm('Delete category?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No product categories created yet. Add your first category on the right before creating Store Products.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $categories->links() }}</div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="mc-card p-4">
            <h5 class="mb-3">Add New Category</h5>
            <form action="{{ route('admin.categories.store') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Category Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Bootstrap Icon Class</label>
                    <input type="text" name="icon" class="form-control" placeholder="bi-capsule">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Sort Order</label>
                    <input type="number" name="sort_order" min="0" value="{{ old('sort_order', 0) }}" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Description</label>
                    <textarea name="description" rows="3" class="form-control">{{ old('description') }}</textarea>
                </div>
                <div class="form-check mb-3">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="catActive" checked>
                    <label class="form-check-label small" for="catActive">Active</label>
                </div>
                <button type="submit" class="btn mc-btn-primary w-100">Create Category</button>
            </form>
        </div>
    </div>
</div>
@endsection
