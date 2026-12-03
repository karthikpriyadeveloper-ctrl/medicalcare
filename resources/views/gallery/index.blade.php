@extends('layouts.app')

@section('title', $clinicSettings['seo_gallery_title'] ?? ('Gallery - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic')))
@section('meta_description', $clinicSettings['seo_gallery_description'] ?? ($clinicSettings['seo_default_description'] ?? ''))

@section('content')
<x-page-header
    title="Clinic Photo Gallery"
    subtitle="Explore our reception, consultation rooms, diagnostic suites, and welcoming patient areas."
    :breadcrumbs="['Gallery' => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        @if($categories->isNotEmpty())
            <div class="d-flex flex-wrap gap-2 mb-4">
                <a href="{{ route('gallery.index') }}" class="btn btn-sm rounded-pill {{ ! request('category') ? 'mc-btn-primary' : 'btn-outline-primary' }}">All Photos</a>
                @foreach($categories as $category)
                    <a href="{{ route('gallery.index', ['category' => $category]) }}" class="btn btn-sm rounded-pill {{ request('category') === $category ? 'mc-btn-primary' : 'btn-outline-primary' }}">
                        {{ $category }}
                    </a>
                @endforeach
            </div>
        @endif

        <div class="row g-4">
            @forelse($items as $item)
                <div class="col-sm-6 col-lg-4">
                    <div class="mc-card mc-card-hover overflow-hidden h-100 d-flex flex-column">
                        <button type="button"
                                class="border-0 p-0 bg-transparent text-start js-gallery-trigger"
                                data-bs-toggle="modal"
                                data-bs-target="#galleryLightboxModal"
                                data-image="{{ $item->image_url }}"
                                data-title="{{ $item->title }}"
                                data-caption="{{ $item->caption }}">
                            <img src="{{ $item->image_url }}"
                                 alt="{{ $item->alt_text ?: $item->title }}"
                                 loading="lazy"
                                 style="width: 100%; height: 230px; object-fit: cover;">
                        </button>
                        <div class="p-3 d-flex flex-column flex-grow-1">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <h6 class="mb-0 fw-bold">{{ $item->title }}</h6>
                                @if($item->category)
                                    <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill">{{ $item->category }}</span>
                                @endif
                            </div>
                            @if($item->caption)
                                <p class="small text-muted mb-0 mt-1">{{ $item->caption }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="mc-card p-5 text-center text-muted">No clinic gallery photos uploaded yet.</div>
                </div>
            @endforelse
        </div>

        <div class="mt-4 d-flex justify-content-center">{{ $items->links() }}</div>
    </div>
</section>

<!-- Lightbox Modal -->
<div class="modal fade" id="galleryLightboxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 overflow-hidden">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="lightboxTitle">Clinic Photo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <img id="lightboxImg" src="" alt="" class="img-fluid rounded-3" style="max-height: 70vh; object-fit: contain;">
                <p id="lightboxCaption" class="small text-muted mt-3 mb-0"></p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.js-gallery-trigger').forEach((btn) => {
    btn.addEventListener('click', () => {
        document.getElementById('lightboxImg').src = btn.dataset.image || '';
        document.getElementById('lightboxImg').alt = btn.dataset.title || '';
        document.getElementById('lightboxTitle').textContent = btn.dataset.title || '';
        document.getElementById('lightboxCaption').textContent = btn.dataset.caption || '';
    });
});
</script>
@endpush
