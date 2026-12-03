<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $clinicTheme['primary'] ?? '#0b63ce' }}">
    <link rel="icon" href="{{ $clinicLogoUrl ?? asset('images/clinic-app-icon.svg') }}">
    <title>@yield('title', 'Admin Panel - Medicare Clinic')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <x-theme-head />
    <link href="{{ asset('css/medicare.css') }}?v=7" rel="stylesheet">
    @stack('styles')
</head>
<body>
<x-global-loader />
<div class="container-fluid p-0">
    <div class="row g-0 min-vh-100">
        <!-- Single CRUD-Only Admin Sidebar -->
        <aside class="col-xl-2 col-lg-3 col-md-3 mc-sidebar mc-sidebar-admin p-3 d-none d-md-flex flex-column">
            <a href="{{ route('admin.dashboard') }}" class="d-flex align-items-center gap-2 text-white text-decoration-none mb-3 px-2 pt-1">
                <x-clinic-logo :size="38" />
                <div class="min-w-0">
                    <div class="fw-bold lh-1 text-truncate">Medicare Clinic</div>
                    <small class="text-info">Admin Panel</small>
                </div>
            </a>

            @include('admin.partials.sidebar-nav')
        </aside>

        <!-- Main Workspace -->
        <div class="col-xl-10 col-lg-9 col-md-9 d-flex flex-column mc-workspace-shell">
            <header class="mc-workspace-header px-3 px-md-4 py-3 d-flex justify-content-between align-items-center gap-2 sticky-top">
                <div class="d-flex align-items-center gap-2 gap-md-3 min-w-0">
                    <button class="btn btn-outline-secondary btn-sm d-md-none flex-shrink-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminMobileNav" aria-label="Open admin menu">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                    <h5 class="mb-0 fw-bold text-truncate">@yield('page-title', 'Dashboard')</h5>
                </div>
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <x-theme-toggle size="sm" />
                    <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary d-none d-sm-inline-flex align-items-center gap-1 rounded-3">
                        <i class="bi bi-globe"></i> View Public Site
                    </a>
                    <a href="{{ route('admin.profile') }}" class="btn btn-sm btn-light border rounded-3 d-none d-lg-inline-flex align-items-center gap-1">
                        <i class="bi bi-person-circle text-primary"></i> {{ Str::words(auth()->user()->name, 2, '') }}
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3 d-inline-flex align-items-center gap-1 fw-semibold">
                            <i class="bi bi-box-arrow-right"></i>
                            <span class="d-none d-sm-inline">Logout</span>
                        </button>
                    </form>
                </div>
            </header>

            <main class="p-3 p-md-4 flex-grow-1">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show alert-auto-dismiss rounded-3" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show alert-auto-dismiss rounded-3" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show rounded-3" role="alert">
                        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-octagon-fill me-2"></i>Please fix the following errors:</div>
                        <ul class="mb-0 small ps-3">
                            @foreach($errors->all() as $validationError)
                                <li>{{ $validationError }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</div>

<!-- Mobile & Tablet Offcanvas Admin Sidebar -->
<div class="offcanvas offcanvas-start mc-sidebar-admin text-white" tabindex="-1" id="adminMobileNav">
    <div class="offcanvas-header border-bottom border-secondary border-opacity-25">
        <h5 class="offcanvas-title text-white d-flex align-items-center gap-2">
            <x-clinic-logo :size="30" />
            <span class="text-truncate">Medicare Clinic</span>
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close menu"></button>
    </div>
    <div class="offcanvas-body mc-sidebar mc-sidebar-admin d-flex flex-column">
        @include('admin.partials.sidebar-nav')
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/medicare.js') }}?v=5"></script>
@stack('scripts')
</body>
</html>
