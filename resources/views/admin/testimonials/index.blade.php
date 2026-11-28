@extends('layouts.admin')

@section('title', 'Manage Testimonials - Medicare Admin')
@section('page-title', 'Manage Patient Testimonials')

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="mc-card p-4">
            <h5 class="mb-3">Testimonials</h5>
            @forelse($testimonials as $testimonial)
                <div class="border rounded-3 p-3 mb-3">
                    <form action="{{ route('admin.testimonials.update', $testimonial) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="row g-2 mb-2">
                            <div class="col-md-5">
                                <input type="text" name="patient_name" value="{{ $testimonial->patient_name }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-5">
                                <input type="text" name="patient_title" value="{{ $testimonial->patient_title }}" class="form-control form-control-sm" placeholder="Patient Title">
                            </div>
                            <div class="col-md-2">
                                <input type="number" name="rating" min="1" max="5" value="{{ $testimonial->rating }}" class="form-control form-control-sm" required>
                            </div>
                        </div>
                        <textarea name="message" rows="2" class="form-control form-control-sm mb-2" required>{{ $testimonial->message }}</textarea>
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex gap-3 small">
                                <label><input type="checkbox" name="is_featured" value="1" @checked($testimonial->is_featured)> Featured</label>
                                <label><input type="checkbox" name="is_active" value="1" @checked($testimonial->is_active)> Active</label>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                                <button type="submit" form="delete-testimonial-{{ $testimonial->id }}" class="btn btn-sm btn-outline-danger">Delete</button>
                            </div>
                        </div>
                    </form>
                    <form id="delete-testimonial-{{ $testimonial->id }}" action="{{ route('admin.testimonials.destroy', $testimonial) }}" method="POST" onsubmit="return confirm('Delete testimonial?');" class="d-none">
                        @csrf
                        @method('DELETE')
                    </form>
                </div>
            @empty
                <p class="text-muted">No testimonials found.</p>
            @endforelse
            <div class="mt-3">{{ $testimonials->links() }}</div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="mc-card p-4">
            <h5 class="mb-3">Add Testimonial</h5>
            <form action="{{ route('admin.testimonials.store') }}" method="POST">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Patient Name</label>
                    <input type="text" name="patient_name" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Title / Department</label>
                    <input type="text" name="patient_title" class="form-control" placeholder="Cardiology Patient">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Rating (1-5)</label>
                    <input type="number" name="rating" min="1" max="5" value="5" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Message</label>
                    <textarea name="message" rows="3" class="form-control" required></textarea>
                </div>
                <div class="d-flex gap-3 mb-3 small">
                    <label><input type="checkbox" name="is_featured" value="1" checked> Featured</label>
                    <label><input type="checkbox" name="is_active" value="1" checked> Active</label>
                </div>
                <button type="submit" class="btn mc-btn-primary w-100">Add Testimonial</button>
            </form>
        </div>
    </div>
</div>
@endsection
