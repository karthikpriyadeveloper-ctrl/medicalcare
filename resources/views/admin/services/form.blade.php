@extends('layouts.admin')

@section('title', ($service->exists ? 'Edit Service' : 'Add Service') . ' - Medicare Admin')
@section('page-title', $service->exists ? 'Edit Medical Service' : 'Add Medical Service')

@section('content')
<div class="mc-card p-4" style="max-width: 840px;">
    <form action="{{ $service->exists ? route('admin.services.update', $service) : route('admin.services.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @if($service->exists) @method('PUT') @endif

        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label fw-semibold">Service Title <span class="text-danger">*</span></label>
                <input type="text" name="title" value="{{ old('title', $service->title) }}" class="form-control @error('title') is-invalid @enderror" required>
                @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Bootstrap Icon Class</label>
                <input type="text" name="icon" value="{{ old('icon', $service->icon) }}" class="form-control @error('icon') is-invalid @enderror" placeholder="bi-heart-pulse">
                @error('icon') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Department / Specialization</label>
                <input type="text" name="department" list="serviceDepartmentSuggestions" value="{{ old('department', $service->department) }}" class="form-control @error('department') is-invalid @enderror" placeholder="e.g. General Medicine">
                <datalist id="serviceDepartmentSuggestions">
                    @foreach($departments as $dept)
                        <option value="{{ $dept->name }}">
                        @if($dept->specialization && $dept->specialization !== $dept->name)
                            <option value="{{ $dept->specialization }}">
                        @endif
                    @endforeach
                    @foreach($specializations as $spec)
                        <option value="{{ $spec->name }}">
                    @endforeach
                </datalist>
                @error('department') <div class="invalid-feedback">{{ $message }}</div> @enderror
                @if($departments->isEmpty() && $specializations->isEmpty())
                    <div class="form-text">No departments added yet. <a href="{{ route('admin.departments.index') }}">Add Departments</a> for consistent matching.</div>
                @endif
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Price (₹)</label>
                <input type="number" step="0.01" min="0" name="price" value="{{ old('price', $service->price) }}" class="form-control @error('price') is-invalid @enderror">
                @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Duration</label>
                <input type="text" name="duration" value="{{ old('duration', $service->duration) }}" class="form-control @error('duration') is-invalid @enderror" placeholder="45 mins">
                @error('duration') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Short Description <span class="text-danger">*</span></label>
                <input type="text" name="short_description" value="{{ old('short_description', $service->short_description) }}" class="form-control @error('short_description') is-invalid @enderror" required>
                @error('short_description') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Full Description <span class="text-danger">*</span></label>
                <textarea name="description" rows="5" class="form-control @error('description') is-invalid @enderror" required>{{ old('description', $service->description) }}</textarea>
                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Service Image</label>
                <input type="file" name="image" accept="image/*" class="form-control @error('image') is-invalid @enderror">
                @error('image') <div class="invalid-feedback">{{ $message }}</div> @enderror
                @if($service->exists && $service->image)
                    <div class="mt-2 d-flex align-items-center gap-2">
                        <img src="{{ $service->image_url }}" alt="{{ $service->title }}" style="width: 48px; height: 48px; object-fit: cover;" class="rounded border">
                        <span class="small text-muted">Current service image</span>
                    </div>
                @endif
            </div>
            <div class="col-12 d-flex gap-4">
                <div class="form-check">
                    <input type="hidden" name="is_featured" value="0">
                    <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="srvFeatured" @checked(old('is_featured', $service->is_featured))>
                    <label class="form-check-label fw-semibold" for="srvFeatured">Featured</label>
                </div>
                <div class="form-check">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="srvActive" @checked(old('is_active', $service->is_active ?? true))>
                    <label class="form-check-label fw-semibold" for="srvActive">Active</label>
                </div>
            </div>
            <div class="col-12 mt-3 d-flex gap-2">
                <button type="submit" class="btn mc-btn-primary px-4">{{ $service->exists ? 'Update Service' : 'Save Service' }}</button>
                <a href="{{ route('admin.services.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </div>
    </form>
</div>
@endsection
