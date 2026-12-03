@extends('layouts.admin')

@section('title', 'Testimonials Management - Admin Panel')
@section('page-title', 'Testimonials Management')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="mc-card p-4">
            <h5 class="mb-3">Add Patient Testimonial</h5>
            <form action="{{ route('admin.testimonials.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Patient Name <span class="text-danger">*</span></label>
                    <input type="text" name="patient_name" value="{{ old('patient_name') }}" class="form-control" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-7">
                        <label class="form-label small fw-semibold">Subtitle / Treatment</label>
                        <input type="text" name="patient_title" value="{{ old('patient_title') }}" class="form-control" placeholder="e.g. Cardiology Patient">
                    </div>
                    <div class="col-5">
                        <label class="form-label small fw-semibold">Rating (1-5)</label>
                        <select name="rating" class="form-select">
                            @foreach([5, 4, 3, 2, 1] as $stars)
                                <option value="{{ $stars }}" @selected((int) old('rating', 5) === $stars)>{{ $stars }} Stars</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-7">
                        <label class="form-label small fw-semibold">Avatar Photo (Optional)</label>
                        <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
                    </div>
                    <div class="col-5">
                        <label class="form-label small fw-semibold">Display Order</label>
                        <input type="number" name="sort_order" min="0" value="{{ old('sort_order', 0) }}" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Feedback Message <span class="text-danger">*</span></label>
                    <textarea name="message" rows="4" class="form-control" required>{{ old('message') }}</textarea>
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="testAct" checked>
                    <label class="form-check-label small fw-semibold" for="testAct">Active on Public Website</label>
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="testFeat" checked>
                    <label class="form-check-label small fw-semibold" for="testFeat">Featured on Home Page</label>
                </div>
                <button type="submit" class="btn mc-btn-primary w-100">Add Testimonial</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="mc-card p-4">
            <h5 class="mb-3">All Testimonials</h5>
            <div class="d-grid gap-3">
                @forelse($testimonials as $t)
                    <div class="border rounded-3 p-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <strong>{{ $t->patient_name }}</strong>
                                @if($t->patient_title)
                                    <span class="small text-muted">· {{ $t->patient_title }}</span>
                                @endif
                                <span class="text-warning ms-2">
                                    @for($i = 1; $i <= 5; $i++)
                                        <i class="bi {{ $i <= $t->rating ? 'bi-star-fill' : 'bi-star' }}"></i>
                                    @endfor
                                </span>
                            </div>
                            <div class="d-flex gap-2">
                                <form action="{{ route('admin.testimonials.toggle', $t) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="badge border-0 rounded-pill px-3 py-1 {{ $t->is_active ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}">
                                        {{ $t->is_active ? 'Active' : 'Hidden' }}
                                    </button>
                                </form>
                                <form action="{{ route('admin.testimonials.destroy', $t) }}" method="POST" onsubmit="return confirm('Delete testimonial?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-3">Delete</button>
                                </form>
                            </div>
                        </div>

                        <form action="{{ route('admin.testimonials.update', $t) }}" method="POST" enctype="multipart/form-data" class="row g-2 align-items-end pt-2 border-top">
                            @csrf
                            @method('PUT')
                            <div class="col-md-4">
                                <input type="text" name="patient_name" value="{{ $t->patient_name }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-3">
                                <input type="text" name="patient_title" value="{{ $t->patient_title }}" class="form-control form-control-sm" placeholder="Subtitle">
                            </div>
                            <div class="col-md-2">
                                <select name="rating" class="form-select form-select-sm">
                                    @foreach([5, 4, 3, 2, 1] as $s)
                                        <option value="{{ $s }}" @selected($t->rating === $s)>{{ $s }} ★</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <input type="number" name="sort_order" min="0" value="{{ $t->sort_order }}" class="form-control form-control-sm" title="Display Order">
                            </div>
                            <div class="col-12">
                                <textarea name="message" rows="2" class="form-control form-control-sm" required>{{ $t->message }}</textarea>
                            </div>
                            <div class="col-md-5">
                                <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-5 d-flex gap-3 small">
                                <label><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($t->is_active)> Active</label>
                                <label><input class="form-check-input" type="checkbox" name="is_featured" value="1" @checked($t->is_featured)> Featured</label>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-sm btn-primary w-100 rounded-3">Save</button>
                            </div>
                        </form>
                    </div>
                @empty
                    <p class="small text-muted mb-0">No testimonials yet.</p>
                @endforelse
            </div>
            <div class="mt-3">{{ $testimonials->links() }}</div>
        </div>
    </div>
</div>
@endsection
