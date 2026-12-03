@extends('layouts.admin')

@section('title', ($service->exists ? 'Edit Service' : 'Add Service') . ' - Admin Panel')
@section('page-title', $service->exists ? 'Edit Medical Service' : 'Add Medical Service')

@section('content')
<form action="{{ $service->exists ? route('admin.services.update', $service) : route('admin.services.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @if($service->exists)
        @method('PUT')
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="mc-card p-4">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Service Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" value="{{ old('title', $service->title) }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Display Order</label>
                        <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $service->sort_order ?? 0) }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Department</label>
                        <input type="text" name="department" list="serviceDeptList" value="{{ old('department', $service->department) }}" class="form-control" placeholder="e.g. General Medicine">
                        <datalist id="serviceDeptList">
                            @foreach($departments as $dept)
                                <option value="{{ $dept->name }}">
                            @endforeach
                        </datalist>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Bootstrap Icon Class</label>
                        <input type="text" name="icon" value="{{ old('icon', $service->icon ?? 'bi-heart-pulse') }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Indicative Fee ({{ $clinicSettings['currency_symbol'] ?? '₹' }})</label>
                        <input type="number" step="0.01" min="0" name="price" value="{{ old('price', $service->price) }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Typical Duration</label>
                        <input type="text" name="duration" value="{{ old('duration', $service->duration) }}" class="form-control" placeholder="e.g. 25 mins">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Short Summary <span class="text-danger">*</span></label>
                        <textarea name="short_description" rows="2" class="form-control" required>{{ old('short_description', $service->short_description) }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Full Description <span class="text-danger">*</span></label>
                        <textarea name="description" rows="6" class="form-control" required>{{ old('description', $service->description) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="mc-card p-4">
                <h6 class="fw-bold mb-3">Service Image &amp; Status</h6>
                <img src="{{ $service->image_url }}" alt="Preview" class="img-fluid rounded-3 border mb-3" style="width: 100%; max-height: 200px; object-fit: cover;">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Upload Image</label>
                    <input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
                </div>
                @if($service->image)
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="remServiceImg">
                        <label class="form-check-label small text-danger" for="remServiceImg">Remove uploaded image</label>
                    </div>
                @endif

                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="svcActive" @checked(old('is_active', $service->is_active ?? true))>
                    <label class="form-check-label fw-semibold" for="svcActive">Active on Public Website</label>
                </div>
                <div class="form-check form-switch mb-4">
                    <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="svcFeat" @checked(old('is_featured', $service->is_featured))>
                    <label class="form-check-label fw-semibold" for="svcFeat">Featured on Home Page</label>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn mc-btn-primary">{{ $service->exists ? 'Save Changes' : 'Create Service' }}</button>
                    <a href="{{ route('admin.services.index') }}" class="btn btn-outline-secondary rounded-3">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
