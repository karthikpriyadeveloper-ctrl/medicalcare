<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @php
        $faviconUrl = $clinicLogoUrl ?? asset('images/clinic-app-icon.svg');
        $metaTitle = trim($__env->yieldContent('title')) ?: 'Medicare Clinic - Multi-Specialty Healthcare Center';
        $metaDescription = trim($__env->yieldContent('meta_description')) ?: 'Medicare Clinic offers trusted multi-specialty medical consultations, experienced doctors, modern clinical facilities, and convenient online appointment requests.';
    @endphp
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $clinicTheme['primary'] ?? '#0b63ce' }}">
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="keywords" content="Medicare Clinic, multi-specialty clinic, doctors, healthcare, medical services, book appointment">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Medicare Clinic">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <link rel="icon" href="{{ $faviconUrl }}">
    <link rel="apple-touch-icon" href="{{ $faviconUrl }}">
    <title>{{ $metaTitle }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <x-theme-head />
    <link href="{{ asset('css/medicare.css') }}?v=6" rel="stylesheet">
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100 mc-has-bottom-nav">
    <x-global-loader />

    <!-- Top Clinic Info Bar -->
    <div class="mc-topbar py-2 d-none d-lg-block">
        <div class="container d-flex justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-4 flex-wrap">
                <a href="tel:+918041238900" class="text-decoration-none text-reset">
                    <i class="bi bi-telephone-fill text-primary me-1"></i> +91 80 4123 8900
                </a>
                <a href="mailto:care@medicareclinic.com" class="text-decoration-none text-reset">
                    <i class="bi bi-envelope-fill text-primary me-1"></i> care@medicareclinic.com
                </a>
                <span><i class="bi bi-clock-fill text-primary me-1"></i> Mon - Sat: 08:00 AM - 08:30 PM | Sun: 09:00 AM - 01:00 PM</span>
            </div>
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                <a href="tel:+918041239911" class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle rounded-pill px-3 py-1 fw-semibold text-decoration-none">
                    <i class="bi bi-heart-pulse-fill me-1"></i> Emergency: +91 80 4123 9911
                </a>
            </div>
        </div>
    </div>

    <!-- Sticky Hospital Navigation -->
    <nav class="navbar navbar-expand-xl sticky-top mc-navbar py-2">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="{{ route('home') }}">
                <x-clinic-logo :size="40" />
                <span class="mc-brand-title">Medicare Clinic</span>
            </a>

            <div class="d-flex align-items-center gap-2 order-xl-3 flex-shrink-0">
                <x-theme-toggle size="sm" />

                @auth
                    @if(auth()->user()->canAccessAdminPanel())
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-primary btn-sm rounded-3 fw-semibold d-none d-sm-inline-flex align-items-center gap-1">
                            <i class="bi bi-speedometer2"></i> Admin Panel
                        </a>
                    @endif
                @endauth

                <a href="{{ route('appointments.create') }}" class="btn mc-btn-primary btn-sm d-none d-md-inline-flex align-items-center gap-1 px-3 text-nowrap">
                    <i class="bi bi-calendar2-check"></i> Book Appointment
                </a>

                <button class="navbar-toggler border-0 p-1" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
            </div>

            <div class="collapse navbar-collapse order-xl-2" id="mainNavbar">
                <ul class="navbar-nav mx-auto mb-2 mb-xl-0 gap-xxl-1 pt-2 pt-xl-0">
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}">About Us</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('doctors.*') ? 'active' : '' }}" href="{{ route('doctors.index') }}">Doctors</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('services.*') ? 'active' : '' }}" href="{{ route('services.index') }}">Services</a></li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle {{ request()->routeIs('departments.*', 'specializations.*', 'facilities.*', 'gallery.*', 'testimonials.*') ? 'active' : '' }}" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Clinic Care
                        </a>
                        <ul class="dropdown-menu border-0 shadow rounded-3 mt-1">
                            <li><a class="dropdown-item py-2" href="{{ route('departments.index') }}"><i class="bi bi-diagram-3 text-primary me-2"></i>Departments</a></li>
                            <li><a class="dropdown-item py-2" href="{{ route('specializations.index') }}"><i class="bi bi-bookmark-star text-primary me-2"></i>Specializations</a></li>
                            <li><a class="dropdown-item py-2" href="{{ route('facilities.index') }}"><i class="bi bi-building-check text-primary me-2"></i>Facilities</a></li>
                            <li><a class="dropdown-item py-2" href="{{ route('gallery.index') }}"><i class="bi bi-images text-primary me-2"></i>Gallery</a></li>
                            <li><a class="dropdown-item py-2" href="{{ route('testimonials.index') }}"><i class="bi bi-chat-quote text-primary me-2"></i>Testimonials</a></li>
                        </ul>
                    </li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('contact.*') ? 'active' : '' }}" href="{{ route('contact.index') }}">Contact Us</a></li>
                </ul>
                <div class="d-grid gap-2 d-md-none mt-2 pb-2">
                    <a href="{{ route('appointments.create') }}" class="btn mc-btn-primary">
                        <i class="bi bi-calendar2-check me-1"></i>Request Appointment
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Flash Alerts -->
    @if(session('success') || session('error') || session('status'))
        <div class="container mt-3">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show alert-auto-dismiss rounded-3 shadow-sm" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if(session('status'))
                <div class="alert alert-info alert-dismissible fade show alert-auto-dismiss rounded-3 shadow-sm" role="alert">
                    <i class="bi bi-info-circle-fill me-2"></i>{{ session('status') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show alert-auto-dismiss rounded-3 shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
        </div>
    @endif

    <main class="flex-grow-1">
        @yield('content')
    </main>

    <!-- Professional Clinic Footer -->
    <footer class="mc-footer pt-5 pb-4 mt-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <x-clinic-logo :size="42" />
                        <span class="fs-5 fw-bold text-white">Medicare Clinic</span>
                    </div>
                    <p class="small text-white text-opacity-75 mb-3">
                        Delivering compassionate, evidence-based clinical consultations, modern diagnostics, and multi-specialty family healthcare in a calm, patient-first environment.
                    </p>
                    <a href="{{ route('appointments.create') }}" class="btn mc-btn-primary btn-sm rounded-3">
                        <i class="bi bi-calendar2-check me-1"></i> Book Appointment
                    </a>
                </div>

                <div class="col-6 col-lg-2 col-md-6">
                    <h6 class="text-white fw-bold mb-3">Clinic</h6>
                    <ul class="list-unstyled d-grid gap-2 small">
                        <li><a href="{{ route('home') }}">Home</a></li>
                        <li><a href="{{ route('about') }}">About Us</a></li>
                        <li><a href="{{ route('doctors.index') }}">Our Doctors</a></li>
                        <li><a href="{{ route('departments.index') }}">Departments</a></li>
                        <li><a href="{{ route('specializations.index') }}">Specializations</a></li>
                    </ul>
                </div>

                <div class="col-6 col-lg-3 col-md-6">
                    <h6 class="text-white fw-bold mb-3">Patient Care</h6>
                    <ul class="list-unstyled d-grid gap-2 small">
                        <li><a href="{{ route('services.index') }}">Medical Services</a></li>
                        <li><a href="{{ route('facilities.index') }}">Clinic Facilities</a></li>
                        <li><a href="{{ route('gallery.index') }}">Photo Gallery</a></li>
                        <li><a href="{{ route('testimonials.index') }}">Patient Testimonials</a></li>
                        <li><a href="{{ route('appointments.create') }}">Appointment Request</a></li>
                    </ul>
                </div>

                <div class="col-lg-3 col-md-6">
                    <h6 class="text-white fw-bold mb-3">Contact Us</h6>
                    <ul class="list-unstyled d-grid gap-2 small text-white text-opacity-75">
                        <li><i class="bi bi-geo-alt-fill text-info me-2"></i>120 Healthcare Avenue, Indiranagar, Bengaluru, Karnataka 560038</li>
                        <li><i class="bi bi-telephone-fill text-info me-2"></i>+91 80 4123 8900</li>
                        <li><i class="bi bi-heart-pulse-fill text-danger me-2"></i>Emergency: +91 80 4123 9911</li>
                        <li><i class="bi bi-envelope-fill text-info me-2"></i>care@medicareclinic.com</li>
                        <li><i class="bi bi-clock-fill text-info me-2"></i>Mon - Sat: 08:00 AM - 08:30 PM</li>
                    </ul>
                </div>
            </div>

            <hr class="border-secondary my-4 opacity-25">

            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center small text-white text-opacity-75 gap-2 text-center text-md-start">
                <span>&copy; {{ date('Y') }} Medicare Clinic. All rights reserved.</span>
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a href="{{ route('privacy') }}">Privacy Policy</a>
                    <a href="{{ route('terms') }}">Terms &amp; Conditions</a>
                    <a href="{{ route('contact.index') }}">Contact Us</a>
                    @auth
                        <a href="{{ route('admin.dashboard') }}">Admin Panel</a>
                    @else
                        <a href="{{ route('login') }}">Admin Login</a>
                    @endauth
                </div>
            </div>
        </div>
    </footer>

    <!-- Mobile Bottom Navigation -->
    <nav class="mc-bottom-nav d-lg-none" aria-label="Mobile Navigation">
        <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">
            <i class="bi bi-house-door-fill"></i>
            <span>Home</span>
        </a>
        <a href="{{ route('doctors.index') }}" class="{{ request()->routeIs('doctors.*') ? 'active' : '' }}">
            <i class="bi bi-person-badge-fill"></i>
            <span>Doctors</span>
        </a>
        <a href="{{ route('appointments.create') }}" class="{{ request()->routeIs('appointments.*') ? 'active' : '' }}">
            <i class="bi bi-calendar2-check-fill"></i>
            <span>Book</span>
        </a>
        <a href="{{ route('services.index') }}" class="{{ request()->routeIs('services.*') ? 'active' : '' }}">
            <i class="bi bi-heart-pulse-fill"></i>
            <span>Services</span>
        </a>
        <a href="{{ route('contact.index') }}" class="{{ request()->routeIs('contact.*') ? 'active' : '' }}">
            <i class="bi bi-telephone-fill"></i>
            <span>Contact</span>
        </a>
    </nav>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/medicare.js') }}?v=5"></script>
    @stack('scripts')
</body>
</html>
