<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $clinicTheme['primary'] ?? '#0b63ce' }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" href="{{ ! empty($clinicSettings['clinic_logo']) ? $clinicSettings['clinic_logo'] : asset('images/clinic-app-icon.svg') }}">
    <link rel="apple-touch-icon" href="{{ ! empty($clinicSettings['clinic_logo']) ? $clinicSettings['clinic_logo'] : asset('images/clinic-app-icon.svg') }}">
    <title>@yield('title', ($clinicSettings['clinic_name'] ?? 'Medicare Clinic & Pharmacy'))</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <x-theme-head />
    <link href="{{ asset('css/medicare.css') }}?v=5" rel="stylesheet">
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100 mc-has-bottom-nav">
    <x-global-loader />
    <!-- Top Info Bar -->
    <div class="mc-topbar py-2 d-none d-lg-block">
        <div class="container d-flex justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-4 flex-wrap">
                <span><i class="bi bi-telephone-fill text-primary me-1"></i> {{ $clinicSettings['clinic_phone'] ?: '+91 80 4123 8900' }}</span>
                <span><i class="bi bi-envelope-fill text-primary me-1"></i> {{ $clinicSettings['clinic_email'] ?: 'care@medicareclinic.com' }}</span>
                <span><i class="bi bi-clock-fill text-success me-1"></i> {{ $clinicSettings['clinic_hours'] ?: 'Mon - Sat: 08:00 AM - 09:00 PM' }}</span>
            </div>
            <div class="d-flex align-items-center gap-3 flex-shrink-0">
                <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle rounded-pill px-3 py-1 fw-semibold">
                    <i class="bi bi-heart-pulse-fill me-1"></i> Emergency: {{ $clinicSettings['emergency_phone'] ?: '+91 80 4123 9911' }}
                </span>
            </div>
        </div>
    </div>

    <!-- Sticky Navbar -->
    <nav class="navbar navbar-expand-xl sticky-top mc-navbar py-2">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="{{ route('home') }}">
                <x-clinic-logo :size="38" />
                <span class="mc-brand-title">{{ $clinicSettings['clinic_name'] ?? 'Medicare Clinic' }}</span>
            </a>

            <div class="d-flex align-items-center gap-1 gap-sm-2 order-xl-3 flex-shrink-0">
                <x-theme-toggle size="sm" />

                @auth
                    <div class="dropdown">
                        <button class="btn btn-light border dropdown-toggle rounded-3 fw-semibold btn-sm py-1 px-2 px-sm-3" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle text-primary me-1"></i>
                            <span class="d-none d-sm-inline">{{ Str::words(auth()->user()->name, 2, '') }}</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 mt-2">
                            @if(auth()->user()->isNurse())
                                <li><a class="dropdown-item py-2" href="{{ route('nurse.dashboard') }}"><i class="bi bi-clipboard2-pulse me-2 text-success"></i>Nurse Clinic Desk</a></li>
                            @elseif(auth()->user()->isDoctor())
                                <li><a class="dropdown-item py-2" href="{{ route('doctor.dashboard') }}"><i class="bi bi-clipboard2-heart me-2 text-primary"></i>Doctor Panel</a></li>
                            @elseif(auth()->user()->isReceptionist())
                                <li><a class="dropdown-item py-2" href="{{ route('reception.dashboard') }}"><i class="bi bi-person-vcard me-2 text-warning"></i>Reception Desk</a></li>
                            @elseif(auth()->user()->isPharmacist())
                                <li><a class="dropdown-item py-2" href="{{ route('pharmacy.dashboard') }}"><i class="bi bi-capsule-pill me-2 text-info"></i>Pharmacy Desk</a></li>
                            @elseif(auth()->user()->isLabTechnician())
                                <li><a class="dropdown-item py-2" href="{{ route('lab.dashboard') }}"><i class="bi bi-eyedropper me-2 text-danger"></i>Laboratory Desk</a></li>
                            @elseif(auth()->user()->isAccountant())
                                <li><a class="dropdown-item py-2" href="{{ route('billing.dashboard') }}"><i class="bi bi-receipt me-2 text-primary"></i>Billing &amp; Accounts</a></li>
                            @elseif(auth()->user()->isAdmin() || auth()->user()->isSuperAdmin())
                                <li><a class="dropdown-item py-2" href="{{ route('nurse.dashboard') }}"><i class="bi bi-clipboard2-pulse me-2 text-success"></i>Nurse Desk</a></li>
                                <li><a class="dropdown-item py-2" href="{{ route('doctor.dashboard') }}"><i class="bi bi-clipboard2-heart me-2 text-primary"></i>Doctor Panel</a></li>
                                <li><a class="dropdown-item py-2" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2 me-2 text-primary"></i>Admin Console</a></li>
                            @else
                                <li><a class="dropdown-item py-2" href="{{ route('patient.dashboard') }}"><i class="bi bi-speedometer2 me-2 text-primary"></i>Patient Dashboard</a></li>
                                <li><a class="dropdown-item py-2" href="{{ route('patient.history') }}"><i class="bi bi-file-earmark-medical me-2 text-primary"></i>History, Tablets &amp; Bills</a></li>
                                <li><a class="dropdown-item py-2" href="{{ route('patient.appointments') }}"><i class="bi bi-calendar2-check me-2 text-primary"></i>My Appointments</a></li>
                                <li><a class="dropdown-item py-2" href="{{ route('patient.staff') }}"><i class="bi bi-people me-2 text-primary"></i>Doctors &amp; Nurses</a></li>
                            @endif
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item py-2 text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline-primary btn-sm rounded-3 fw-semibold d-none d-sm-inline-flex align-items-center px-2 px-xxl-3 text-nowrap">Panel Login</a>
                    <a href="{{ route('appointments.create') }}" class="btn mc-btn-primary btn-sm d-none d-md-inline-flex align-items-center px-2 px-xxl-3 text-nowrap">Book Visit</a>
                @endauth

                <button class="navbar-toggler border-0 p-1" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
            </div>

            <div class="collapse navbar-collapse order-xl-2" id="mainNavbar">
                <ul class="navbar-nav mx-auto mb-2 mb-xl-0 gap-xxl-1 pt-2 pt-xl-0">
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('services.*') ? 'active' : '' }}" href="{{ route('services.index') }}">Treatments</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('doctors.*') ? 'active' : '' }}" href="{{ route('doctors.index') }}">Doctors &amp; Nurses</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('appointments.create') ? 'active' : '' }}" href="{{ route('appointments.create') }}">Book Appointment</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('shop.*') ? 'active' : '' }}" href="{{ route('shop.index') }}">Pharmacy</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('contact.*') ? 'active' : '' }}" href="{{ route('contact.index') }}">Contact</a></li>
                </ul>
                @guest
                    <div class="d-flex gap-2 d-sm-none mt-2 pb-2">
                        <a href="{{ route('login') }}" class="btn btn-outline-primary w-50">Login</a>
                        <a href="{{ route('register') }}" class="btn mc-btn-primary w-50">Register</a>
                    </div>
                @endguest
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
                <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
        </div>
    @endif

    <main class="flex-grow-1">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="mc-footer pt-5 pb-4 mt-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <x-clinic-logo :size="40" />
                        <span class="fs-5 fw-bold text-white">{{ $clinicSettings['clinic_name'] ?? 'Medicare Clinic & Pharmacy' }}</span>
                    </div>
                    <p class="small text-white text-opacity-75">
                        {{ $clinicSettings['clinic_tagline'] ?? 'Comprehensive Care & Trusted Pharmacy Under One Roof. Delivering compassionate diagnostics, specialist consultations, and certified medical supplies.' }}
                    </p>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <a href="{{ route('appointments.create') }}" class="btn mc-btn-primary btn-sm rounded-3">
                            <i class="bi bi-calendar2-plus me-1"></i> Book Visit
                        </a>
                        <a href="{{ route('shop.index') }}" class="btn btn-outline-light btn-sm rounded-3">
                            <i class="bi bi-bag-heart me-1"></i> Pharmacy Store
                        </a>
                    </div>
                </div>

                <div class="col-6 col-lg-2 col-md-6">
                    <h6 class="text-white fw-bold mb-3">Quick Links</h6>
                    <ul class="list-unstyled d-grid gap-2 small">
                        <li><a href="{{ route('home') }}">Home</a></li>
                        <li><a href="{{ route('about') }}">About Us</a></li>
                        <li><a href="{{ route('doctors.index') }}">Our Doctors</a></li>
                        <li><a href="{{ route('services.index') }}">Medical Services</a></li>
                        <li><a href="{{ route('faq') }}">FAQ</a></li>
                    </ul>
                </div>

                <div class="col-6 col-lg-3 col-md-6">
                    <h6 class="text-white fw-bold mb-3">Patient &amp; Store</h6>
                    <ul class="list-unstyled d-grid gap-2 small">
                        <li><a href="{{ route('appointments.create') }}">Book Appointment</a></li>
                        <li><a href="{{ route('shop.index') }}">Medical Products Store</a></li>
                        <li><a href="{{ route('cart.index') }}">Shopping Cart</a></li>
                        <li><a href="{{ route('privacy') }}">Privacy Policy</a></li>
                        <li><a href="{{ route('terms') }}">Terms &amp; Conditions</a></li>
                    </ul>
                </div>

                <div class="col-lg-3 col-md-6">
                    <h6 class="text-white fw-bold mb-3">Contact Us</h6>
                    <ul class="list-unstyled d-grid gap-2 small text-white text-opacity-75">
                        <li><i class="bi bi-geo-alt-fill text-info me-2"></i>{{ $clinicSettings['clinic_address'] ?: '120 Healthcare Avenue, Indiranagar, Bengaluru' }}</li>
                        <li><i class="bi bi-telephone-fill text-info me-2"></i>{{ $clinicSettings['clinic_phone'] ?: '+91 80 4123 8900' }}</li>
                        <li><i class="bi bi-envelope-fill text-info me-2"></i>{{ $clinicSettings['clinic_email'] ?: 'care@medicareclinic.com' }}</li>
                        <li><i class="bi bi-clock-fill text-info me-2"></i>{{ $clinicSettings['clinic_hours'] ?: 'Mon - Sat: 08:00 AM - 09:00 PM' }}</li>
                    </ul>
                </div>
            </div>

            <hr class="border-secondary my-4 opacity-25">

            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center small text-white text-opacity-75 gap-2 text-center text-md-start">
                <span>&copy; {{ date('Y') }} {{ $clinicSettings['clinic_name'] ?? 'Medicare Clinic & Pharmacy' }}. All rights reserved.</span>
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a href="{{ route('privacy') }}">Privacy Policy</a>
                    <a href="{{ route('terms') }}">Terms &amp; Conditions</a>
                    <a href="{{ route('contact.index') }}">Support</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Phone & Tablet App Bottom Navigation Bar -->
    <nav class="mc-bottom-nav d-lg-none" aria-label="Mobile Navigation">
        <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">
            <i class="bi bi-house-door-fill"></i>
            <span>Home</span>
        </a>
        <a href="{{ route('services.index') }}" class="{{ request()->routeIs('services.*') ? 'active' : '' }}">
            <i class="bi bi-heart-pulse-fill"></i>
            <span>Treatments</span>
        </a>
        <a href="{{ route('appointments.create') }}" class="{{ request()->routeIs('appointments.*') ? 'active' : '' }}">
            <i class="bi bi-calendar2-plus-fill"></i>
            <span>Book</span>
        </a>
        @auth
            @if(auth()->user()->isNurse())
                <a href="{{ route('nurse.dashboard') }}" class="{{ request()->routeIs('nurse.*') ? 'active' : '' }}">
                    <i class="bi bi-clipboard2-pulse-fill"></i>
                    <span>Nurse</span>
                </a>
                <a href="{{ route('nurse.history') }}">
                    <i class="bi bi-clock-history"></i>
                    <span>History</span>
                </a>
            @elseif(auth()->user()->isDoctor())
                <a href="{{ route('doctor.dashboard') }}" class="{{ request()->routeIs('doctor.*') ? 'active' : '' }}">
                    <i class="bi bi-clipboard2-heart"></i>
                    <span>Doctor</span>
                </a>
                <a href="{{ route('doctor.history') }}">
                    <i class="bi bi-clock-history"></i>
                    <span>History</span>
                </a>
            @elseif(auth()->user()->isAdmin() || auth()->user()->isSuperAdmin())
                <a href="{{ route('admin.dashboard') }}">
                    <i class="bi bi-speedometer2"></i>
                    <span>Admin</span>
                </a>
                <a href="{{ route('doctor.dashboard') }}">
                    <i class="bi bi-clipboard2-heart"></i>
                    <span>Doctor</span>
                </a>
            @else
                <a href="{{ route('patient.history') }}" class="{{ request()->routeIs('patient.history*') ? 'active' : '' }}">
                    <i class="bi bi-capsule-pill"></i>
                    <span>History</span>
                </a>
                <a href="{{ route('patient.dashboard') }}" class="{{ request()->routeIs('patient.dashboard', 'patient.appointments*', 'patient.profile*', 'patient.staff') ? 'active' : '' }}">
                    <i class="bi bi-person-circle"></i>
                    <span>My Panel</span>
                </a>
            @endif
        @else
            <a href="{{ route('doctors.index') }}" class="{{ request()->routeIs('doctors.*') ? 'active' : '' }}">
                <i class="bi bi-people-fill"></i>
                <span>Team</span>
            </a>
            <a href="{{ route('login') }}" class="{{ request()->routeIs('login', 'register') ? 'active' : '' }}">
                <i class="bi bi-box-arrow-in-right"></i>
                <span>Login</span>
            </a>
        @endauth
    </nav>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/medicare.js') }}?v=4"></script>
    @stack('scripts')
</body>
</html>
