@extends('layouts.admin')

@section('title', ($facility->exists ? 'Edit Facility' : 'Add Facility') . ' - Admin Panel')
@section('page-title', $facility->exists ? 'Edit Clinic Facility' : 'Add Clinic Facility')

@section('content')
<form action="{{ $facility->exists ? route('admin.facilities.update', $facility) : route('admin.facilities.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @if($facility->exists)
        @method('PUT')
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="mc-card p-4">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Facility Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" value="{{ old('title', $facility->title) }}" class="form-control" placeholder="e.g. In-House ECG & Diagnostic Suite" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Display Order</label>
                        <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $facility->sort_order ?? 0) }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Category</label>
                        <input type="text" name="category" value="{{ old('category', $facility->category) }}" class="form-control" placeholder="e.g. Diagnostics">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Icon Class</label>
                        <input type="text" name="icon" value="{{ old('icon', $facility->icon ?? 'bi-hospital') }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Availability</label>
                        <input type="text" name="availability_info" value="{{ old('availability_info', $facility->availability_info) }}" class="form-control" placeholder="e.g. Mon - Sat, 8 AM - 8 PM">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Short Summary <span class="text-danger">*</span></label>
                        <textarea name="short_description" rows="2" class="form-control" required>{{ old('short_description', $facility->short_description) }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Detailed Description</label>
                        <textarea name="description" rows="5" class="form-control">{{ old('description', $facility->description) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="mc-card p-4">
                <h6 class="fw-bold mb-3">Facility Photo &amp; Visibility</h6>
                <img src="{{ $facility->image_url }}" alt="Preview" class="img-fluid rounded-3 border mb-3" style="width: 100%; max-height: 200px; object-fit: cover;">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Upload Photo</label>
                    <input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
                </div>
                @if($facility->image)
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="remFacImg">
                        <label class="form-check-label small text-danger" for="remFacImg">Remove uploaded image</label>
                    </div>
                @endif

                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="facActive" @checked(old('is_active', $facility->is_active ?? true))>
                    <label class="form-check-label fw-semibold" for="facActive">Active on Public Website</label>
                </div>
                <div class="form-check form-switch mb-4">
                    <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="facFeat" @checked(old('is_featured', $facility->is_featured))>
                    <label class="form-check-label fw-semibold" for="facFeat">Featured on Home Page</label>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn mc-btn-primary">{{ $facility->exists ? 'Save Changes' : 'Add Facility' }}</button>
                    <a href="{{ route('admin.facilities.index') }}" class="btn btn-outline-secondary rounded-3">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
