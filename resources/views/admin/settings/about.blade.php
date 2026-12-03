@extends('layouts.admin')

@section('title', 'About Us Management - Admin Panel')
@section('page-title', 'About Us Management')

@section('content')
<form action="{{ route('admin.about.update') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="mc-card p-4 mb-4">
                <h5 class="mb-3">Page Header &amp; Clinic Story</h5>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold">Page Banner Title <span class="text-danger">*</span></label>
                        <input type="text" name="about_page_title" value="{{ old('about_page_title', $settings['about_page_title'] ?? '') }}" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Page Banner Subtitle</label>
                        <textarea name="about_page_subtitle" rows="2" class="form-control">{{ old('about_page_subtitle', $settings['about_page_subtitle'] ?? '') }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Main Story Heading <span class="text-danger">*</span></label>
                        <input type="text" name="about_heading" value="{{ old('about_heading', $settings['about_heading'] ?? '') }}" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Clinic Story / Overview <span class="text-danger">*</span></label>
                        <textarea name="about_story" rows="6" class="form-control" required>{{ old('about_story', $settings['about_story'] ?? '') }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Our Mission</label>
                        <textarea name="about_mission" rows="4" class="form-control">{{ old('about_mission', $settings['about_mission'] ?? '') }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Our Vision</label>
                        <textarea name="about_vision" rows="4" class="form-control">{{ old('about_vision', $settings['about_vision'] ?? '') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="mc-card p-4">
                <h5 class="mb-3">Core Clinical Pillars</h5>
                <div class="row g-3">
                    @foreach([1, 2, 3] as $n)
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Pillar {{ $n }} Title</label>
                            <input type="text" name="about_pillar_{{ $n }}_title" value="{{ old("about_pillar_{$n}_title", $settings["about_pillar_{$n}_title"] ?? '') }}" class="form-control mb-2">
                            <label class="form-label small fw-semibold">Pillar {{ $n }} Description</label>
                            <textarea name="about_pillar_{{ $n }}_text" rows="3" class="form-control form-control-sm">{{ old("about_pillar_{$n}_text", $settings["about_pillar_{$n}_text"] ?? '') }}</textarea>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="mc-card p-4 sticky-top" style="top: 90px;">
                <h5 class="mb-3">About Page Photo</h5>
                @php($aboutImg = \App\Services\MediaStorageService::resolveOptionalUrl($settings['about_image'] ?? null))
                @if($aboutImg)
                    <img src="{{ $aboutImg }}" alt="About Clinic" class="img-fluid rounded-3 border mb-3" style="max-height: 220px; width: 100%; object-fit: cover;">
                @else
                    <div class="p-4 text-center rounded-3 border bg-light-subtle mb-3 text-muted small">
                        <i class="bi bi-hospital fs-2 d-block mb-1"></i>
                        Upload a clinic exterior, reception, or medical team photograph.
                    </div>
                @endif

                <div class="mb-3">
                    <label class="form-label fw-semibold">Upload Photo</label>
                    <input type="file" name="about_image" accept="image/png,image/jpeg,image/webp" class="form-control">
                </div>

                @if($aboutImg)
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="remove_about_image" value="1" id="removeAboutImg">
                        <label class="form-check-label small text-danger" for="removeAboutImg">Remove current photo</label>
                    </div>
                @endif

                <button type="submit" class="btn mc-btn-primary w-100">
                    <i class="bi bi-check-lg me-1"></i>Save About Us Page
                </button>
            </div>
        </div>
    </div>
</form>
@endsection
