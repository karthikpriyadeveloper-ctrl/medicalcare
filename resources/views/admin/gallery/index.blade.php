@extends('layouts.admin')

@section('title', 'Gallery Management - Admin Panel')
@section('page-title', 'Gallery Management')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="mc-card p-4">
            <h5 class="mb-3">Upload Gallery Photo</h5>
            <form action="{{ route('admin.gallery.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Photo Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" value="{{ old('title') }}" class="form-control" placeholder="e.g. Clinic Reception Lounge" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-7">
                        <label class="form-label small fw-semibold">Category</label>
                        <input type="text" name="category" list="galleryCats" value="{{ old('category', 'Clinic Interior') }}" class="form-control">
                        <datalist id="galleryCats">
                            <option value="Clinic Interior">
                            <option value="Consultation Rooms">
                            <option value="Diagnostics">
                            <option value="Patient Comfort">
                            <option value="Events & Camps">
                        </datalist>
                    </div>
                    <div class="col-5">
                        <label class="form-label small fw-semibold">Display Order</label>
                        <input type="number" name="sort_order" min="0" value="{{ old('sort_order', 0) }}" class="form-control">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Photo File <span class="text-danger">*</span></label>
                    <input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="form-control" required>
                    <div class="form-text">Optimized automatically and stored safely in database storage (up to 5 MB).</div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Caption</label>
                    <textarea name="caption" rows="2" class="form-control">{{ old('caption') }}</textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">SEO Alt Text</label>
                    <input type="text" name="alt_text" value="{{ old('alt_text') }}" class="form-control" placeholder="Defaults to title if blank">
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="galAct" checked>
                    <label class="form-check-label small fw-semibold" for="galAct">Active on Public Gallery</label>
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="galFeat" checked>
                    <label class="form-check-label small fw-semibold" for="galFeat">Show on Home Page Preview</label>
                </div>
                <button type="submit" class="btn mc-btn-primary w-100">
                    <i class="bi bi-cloud-arrow-up me-1"></i>Upload to Gallery
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="mc-card p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h5 class="mb-0">Clinic Photo Gallery</h5>
                <form method="GET" class="d-flex gap-2">
                    <select name="category" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <div class="row g-3">
                @forelse($items as $item)
                    <div class="col-md-6">
                        <div class="border rounded-3 overflow-hidden h-100 d-flex flex-column">
                            <div class="position-relative">
                                <img src="{{ $item->image_url }}" alt="{{ $item->alt_text ?: $item->title }}" style="width: 100%; height: 170px; object-fit: cover;">
                                <span class="badge bg-dark bg-opacity-75 position-absolute top-0 start-0 m-2">{{ $item->category ?: 'General' }}</span>
                                <span class="badge {{ $item->is_active ? 'bg-success' : 'bg-secondary' }} position-absolute top-0 end-0 m-2">{{ $item->is_active ? 'Active' : 'Hidden' }}</span>
                            </div>
                            <div class="p-3 flex-grow-1">
                                <form action="{{ route('admin.gallery.update', $item) }}" method="POST" enctype="multipart/form-data" class="d-grid gap-2">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="title" value="{{ $item->title }}" class="form-control form-control-sm fw-semibold" required>
                                    <div class="row g-2">
                                        <div class="col-7">
                                            <input type="text" name="category" value="{{ $item->category }}" class="form-control form-control-sm" placeholder="Category">
                                        </div>
                                        <div class="col-5">
                                            <input type="number" name="sort_order" min="0" value="{{ $item->sort_order }}" class="form-control form-control-sm" title="Display Order">
                                        </div>
                                    </div>
                                    <input type="text" name="caption" value="{{ $item->caption }}" class="form-control form-control-sm" placeholder="Caption">
                                    <input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
                                    <div class="d-flex justify-content-between align-items-center small">
                                        <div class="d-flex gap-3">
                                            <label class="form-check-label">
                                                <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($item->is_active)> Active
                                            </label>
                                            <label class="form-check-label">
                                                <input class="form-check-input" type="checkbox" name="is_featured" value="1" @checked($item->is_featured)> Home
                                            </label>
                                        </div>
                                        <button type="submit" class="btn btn-sm btn-primary rounded-3">Save</button>
                                    </div>
                                </form>
                                <form action="{{ route('admin.gallery.destroy', $item) }}" method="POST" class="mt-2" onsubmit="return confirm('Delete this photo?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger w-100 rounded-3">Delete Photo</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center text-muted py-4">No gallery photos uploaded yet.</div>
                @endforelse
            </div>
            <div class="mt-3">{{ $items->links() }}</div>
        </div>
    </div>
</div>
@endsection
