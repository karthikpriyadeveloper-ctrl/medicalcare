@extends('layouts.admin')

@section('title', 'SEO Settings - Admin Panel')
@section('page-title', 'SEO Settings')

@section('content')
<form action="{{ route('admin.seo.update') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="mc-card p-4 sticky-top" style="top: 90px;">
                <h5 class="mb-3">Global SEO Defaults</h5>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Site Title Suffix</label>
                    <input type="text" name="seo_site_title_suffix" value="{{ old('seo_site_title_suffix', $settings['seo_site_title_suffix'] ?? '') }}" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Default Meta Description</label>
                    <textarea name="seo_default_description" rows="3" class="form-control">{{ old('seo_default_description', $settings['seo_default_description'] ?? '') }}</textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Default Meta Keywords</label>
                    <input type="text" name="seo_default_keywords" value="{{ old('seo_default_keywords', $settings['seo_default_keywords'] ?? '') }}" class="form-control">
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="seo_robots_index" value="1" id="seoRobots" @checked(($settings['seo_robots_index'] ?? '1') === '1')>
                    <label class="form-check-label small fw-semibold" for="seoRobots">Allow Search Engines to Index Website</label>
                </div>

                @php($ogUrl = \App\Services\MediaStorageService::resolveOptionalUrl($settings['seo_og_image'] ?? null))
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Social Share (OG) Image</label>
                    @if($ogUrl)
                        <img src="{{ $ogUrl }}" alt="OG Preview" class="img-fluid rounded-3 border mb-2" style="max-height: 120px; object-fit: cover;">
                    @endif
                    <input type="file" name="seo_og_image" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
                    @if($ogUrl)
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="remove_seo_og_image" value="1" id="removeOg">
                            <label class="form-check-label small text-danger" for="removeOg">Remove OG image</label>
                        </div>
                    @endif
                </div>

                <button type="submit" class="btn mc-btn-primary w-100">
                    <i class="bi bi-check-lg me-1"></i>Save All SEO Settings
                </button>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="mc-card p-4">
                <h5 class="mb-1">Per-Page Meta Titles &amp; Descriptions</h5>
                <p class="small text-muted mb-4">Customize SEO titles and meta descriptions for every public page on the clinic website.</p>

                <div class="d-grid gap-3">
                    @foreach($seoPages as $pageKey => $pageLabel)
                        <div class="border rounded-3 p-3 bg-light-subtle">
                            <div class="fw-bold small text-primary mb-2">{{ $pageLabel }}</div>
                            <div class="row g-2">
                                <div class="col-12">
                                    <label class="form-label small mb-1">Meta Title</label>
                                    <input type="text" name="seo_{{ $pageKey }}_title" value="{{ old("seo_{$pageKey}_title", $settings["seo_{$pageKey}_title"] ?? '') }}" class="form-control form-control-sm">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small mb-1">Meta Description</label>
                                    <textarea name="seo_{{ $pageKey }}_description" rows="2" class="form-control form-control-sm">{{ old("seo_{$pageKey}_description", $settings["seo_{$pageKey}_description"] ?? '') }}</textarea>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
