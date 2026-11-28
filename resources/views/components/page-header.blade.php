@props(['title', 'subtitle' => null, 'breadcrumbs' => []])

<section class="mc-page-banner">
    <div class="container">
        @if(!empty($breadcrumbs))
            <nav aria-label="breadcrumb" class="mb-2">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    @foreach($breadcrumbs as $label => $url)
                        @if($url)
                            <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
                        @else
                            <li class="breadcrumb-item active" aria-current="page">{{ $label }}</li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        @endif
        <h1 class="display-6 fw-bold mb-1">{{ $title }}</h1>
        @if($subtitle)
            <p class="mb-0 text-white text-opacity-75 lead fs-6">{{ $subtitle }}</p>
        @endif
    </div>
</section>
