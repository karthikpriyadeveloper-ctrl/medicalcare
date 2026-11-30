<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $clinicTheme['primary'] ?? '#0c2238' }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" href="{{ ! empty($clinicSettings['clinic_logo']) ? $clinicSettings['clinic_logo'] : asset('images/clinic-app-icon.svg') }}">
    <title>@yield('title', 'Admin Console - Medicare Clinic')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <x-theme-head />
    <link href="{{ asset('css/medicare.css') }}?v=4" rel="stylesheet">
    @stack('styles')
</head>
<body class="mc-has-bottom-nav">
<x-global-loader />
<div class="container-fluid p-0">
    <div class="row g-0 min-vh-100">
        <!-- Admin Sidebar (Dependency-Based Setup & Operations Order) -->
        <aside class="col-lg-2 col-md-3 mc-sidebar mc-sidebar-admin p-3 d-none d-md-flex flex-column">
            <a href="{{ route('admin.dashboard') }}" class="d-flex align-items-center gap-2 text-white text-decoration-none mb-4 px-2 pt-1">
                <x-clinic-logo :size="38" />
                <div class="min-w-0">
                    <div class="fw-bold lh-1 text-truncate">{{ Str::limit($clinicSettings['clinic_name'] ?? 'Medicare', 16, '') }}</div>
                    <small class="text-info">Admin Portal</small>
                </div>
            </a>

            <nav class="nav flex-column flex-grow-1">
                @if(config('medicare.mode') === 'central' && auth()->user()?->hasPermission('clinics.manage'))
                    <a class="nav-link {{ request()->routeIs('central.clinics.*') ? 'active' : '' }}" href="{{ route('central.clinics.index') }}"><i class="bi bi-buildings text-warning"></i> Clinic Instances</a>
                    <hr class="border-secondary border-opacity-25 my-2">
                @endif
                <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2"></i> Overview</a>
                <a class="nav-link {{ request()->routeIs('reception.*') ? 'active' : '' }}" href="{{ route('reception.dashboard') }}"><i class="bi bi-person-vcard text-success"></i> Reception Desk</a>
                <a class="nav-link {{ request()->routeIs('nurse.*') ? 'active' : '' }}" href="{{ route('nurse.dashboard') }}"><i class="bi bi-clipboard2-pulse text-info"></i> Nurse Desk</a>
                <a class="nav-link {{ request()->routeIs('doctor.*') ? 'active' : '' }}" href="{{ route('doctor.dashboard') }}"><i class="bi bi-clipboard2-heart text-warning"></i> Doctor Desk</a>

                <div class="text-uppercase text-white-50 fw-bold px-2 pt-3 pb-1 d-flex align-items-center gap-1" style="font-size: 0.68rem;"><i class="bi bi-gear"></i> 1. Clinic Setup</div>
                <a class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}"><i class="bi bi-sliders"></i> Clinic Settings</a>
                <a class="nav-link {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}" href="{{ route('admin.roles.index') }}"><i class="bi bi-shield-lock"></i> Roles &amp; Permissions</a>
                <a class="nav-link {{ request()->routeIs('admin.departments.index') ? 'active' : '' }}" href="{{ route('admin.departments.index') }}"><i class="bi bi-diagram-3"></i> Departments</a>
                <a class="nav-link {{ request()->routeIs('admin.specializations.*') ? 'active' : '' }}" href="{{ route('admin.specializations.index') }}"><i class="bi bi-bookmark-star"></i> Specializations</a>
                <a class="nav-link {{ request()->routeIs('admin.rooms.*') ? 'active' : '' }}" href="{{ route('admin.rooms.index') }}"><i class="bi bi-door-open"></i> Rooms / Wards / Beds</a>
                <a class="nav-link {{ request()->routeIs('admin.services.*') ? 'active' : '' }}" href="{{ route('admin.services.index') }}"><i class="bi bi-bandaid"></i> Services</a>

                <div class="text-uppercase text-white-50 fw-bold px-2 pt-3 pb-1 d-flex align-items-center gap-1" style="font-size: 0.68rem;"><i class="bi bi-box-seam"></i> 2. Catalogs &amp; Inventory</div>
                <a class="nav-link {{ request()->routeIs('admin.suppliers.*') ? 'active' : '' }}" href="{{ route('admin.suppliers.index') }}"><i class="bi bi-truck"></i> Suppliers</a>
                <a class="nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}" href="{{ route('admin.categories.index') }}"><i class="bi bi-tags"></i> Medicine / Product Categories</a>
                <a class="nav-link {{ request()->routeIs('pharmacy.inventory') ? 'active' : '' }}" href="{{ route('pharmacy.inventory') }}"><i class="bi bi-capsule-pill"></i> Medicines &amp; Stock</a>
                <a class="nav-link {{ request()->routeIs('admin.products.*') ? 'active' : '' }}" href="{{ route('admin.products.index') }}"><i class="bi bi-capsule"></i> Store Products</a>
                <a class="nav-link {{ request()->routeIs('lab.catalog') ? 'active' : '' }}" href="{{ route('lab.catalog') }}"><i class="bi bi-list-check"></i> Lab Tests Catalog</a>

                <div class="text-uppercase text-white-50 fw-bold px-2 pt-3 pb-1 d-flex align-items-center gap-1" style="font-size: 0.68rem;"><i class="bi bi-people"></i> 3. Staff &amp; Doctors</div>
                <a class="nav-link {{ request()->routeIs('admin.nurses.*') ? 'active' : '' }}" href="{{ route('admin.nurses.index') }}"><i class="bi bi-heart-pulse"></i> Nurses</a>
                <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}"><i class="bi bi-person-gear"></i> All Staff &amp; Salaries</a>
                <a class="nav-link {{ request()->routeIs('admin.doctors.index', 'admin.doctors.create', 'admin.doctors.edit') ? 'active' : '' }}" href="{{ route('admin.doctors.index') }}"><i class="bi bi-person-badge"></i> Doctors</a>
                <a class="nav-link {{ request()->routeIs('admin.departments.heads') ? 'active' : '' }}" href="{{ route('admin.departments.heads') }}"><i class="bi bi-award"></i> Department Head Assignment</a>
                <a class="nav-link {{ request()->routeIs('admin.doctors.schedules*') ? 'active' : '' }}" href="{{ route('admin.doctors.schedules') }}"><i class="bi bi-calendar-week"></i> Doctor Schedules</a>

                <div class="text-uppercase text-white-50 fw-bold px-2 pt-3 pb-1 d-flex align-items-center gap-1" style="font-size: 0.68rem;"><i class="bi bi-clipboard2-pulse"></i> 4. Patients &amp; Clinical</div>
                <a class="nav-link {{ request()->routeIs('clinic.patients.*') ? 'active' : '' }}" href="{{ route('clinic.patients.index') }}"><i class="bi bi-folder2-open"></i> Patient EMR Charts</a>
                <a class="nav-link {{ request()->routeIs('admin.patients.*') ? 'active' : '' }}" href="{{ route('admin.patients.index') }}"><i class="bi bi-people"></i> Patient Accounts</a>
                <a class="nav-link {{ request()->routeIs('admin.appointments.*') ? 'active' : '' }}" href="{{ route('admin.appointments.index') }}"><i class="bi bi-calendar2-week"></i> Appointments</a>
                <a class="nav-link {{ request()->routeIs('admin.queue.*') ? 'active' : '' }}" href="{{ route('admin.queue.index') }}"><i class="bi bi-ticket-perforated"></i> Today's Queue &amp; Vitals</a>
                <a class="nav-link {{ request()->routeIs('admin.visits.*') ? 'active' : '' }}" href="{{ route('admin.visits.index') }}"><i class="bi bi-file-earmark-medical"></i> Patient Visits &amp; Rx</a>
                <a class="nav-link {{ request()->routeIs('clinic.orders.*') ? 'active' : '' }}" href="{{ route('clinic.orders.index') }}"><i class="bi bi-clipboard2-check"></i> Doctor Orders</a>
                <a class="nav-link {{ request()->routeIs('pharmacy.dashboard') ? 'active' : '' }}" href="{{ route('pharmacy.dashboard') }}"><i class="bi bi-prescription2"></i> Pharmacy Dispensing</a>
                <a class="nav-link {{ request()->routeIs('lab.dashboard', 'lab.orders.*') ? 'active' : '' }}" href="{{ route('lab.dashboard') }}"><i class="bi bi-eyedropper"></i> Lab Orders &amp; Reports</a>
                <a class="nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}" href="{{ route('admin.orders.index') }}"><i class="bi bi-box-seam"></i> Store Orders</a>

                <div class="text-uppercase text-white-50 fw-bold px-2 pt-3 pb-1 d-flex align-items-center gap-1" style="font-size: 0.68rem;"><i class="bi bi-receipt"></i> 5. Billing, Reports &amp; System</div>
                <a class="nav-link {{ request()->routeIs('billing.*') ? 'active' : '' }}" href="{{ route('billing.dashboard') }}"><i class="bi bi-receipt"></i> Invoices &amp; Payments</a>
                <a class="nav-link {{ request()->routeIs('admin.payments.*') ? 'active' : '' }}" href="{{ route('admin.payments.index') }}"><i class="bi bi-credit-card"></i> Online Payments</a>
                <a class="nav-link {{ request()->routeIs('admin.expenses.*') ? 'active' : '' }}" href="{{ route('admin.expenses.index') }}"><i class="bi bi-wallet2"></i> Expenses</a>
                <a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}"><i class="bi bi-graph-up-arrow"></i> Reports &amp; CSV</a>
                <a class="nav-link {{ request()->routeIs('admin.audit-logs.*') ? 'active' : '' }}" href="{{ route('admin.audit-logs.index') }}"><i class="bi bi-journal-text"></i> Audit Logs</a>
                <a class="nav-link {{ request()->routeIs('admin.testimonials.*') ? 'active' : '' }}" href="{{ route('admin.testimonials.index') }}"><i class="bi bi-chat-quote"></i> Testimonials</a>
                <a class="nav-link {{ request()->routeIs('admin.messages.*') ? 'active' : '' }}" href="{{ route('admin.messages.index') }}"><i class="bi bi-envelope"></i> Contact Messages</a>
                <a class="nav-link {{ request()->routeIs('admin.profile*') ? 'active' : '' }}" href="{{ route('admin.profile') }}"><i class="bi bi-person-circle"></i> Profile</a>
            </nav>

            <div class="pt-3 border-top border-secondary border-opacity-25">
                <a href="{{ route('home') }}" class="nav-link text-info"><i class="bi bi-box-arrow-up-right"></i> View Public Site</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="nav-link w-100 text-start border-0 bg-transparent text-danger">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="col-lg-10 col-md-9 d-flex flex-column mc-workspace-shell">
            <header class="mc-workspace-header px-3 px-md-4 py-3 d-flex justify-content-between align-items-center gap-2 sticky-top">
                <div class="d-flex align-items-center gap-2 gap-md-3 min-w-0">
                    <button class="btn btn-outline-secondary btn-sm d-md-none flex-shrink-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminMobileNav" aria-label="Open admin menu">
                        <i class="bi bi-list"></i>
                    </button>
                    <h5 class="mb-0 fw-bold text-truncate">@yield('page-title', 'Admin Dashboard')</h5>
                </div>
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <x-theme-toggle size="sm" />
                    <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-outline-secondary position-relative" title="Notifications" aria-label="Notifications">
                        <i class="bi bi-bell"></i>
                        @php($unreadBadge = auth()->user()?->unreadNotifications()->count() ?? 0)
                        @if($unreadBadge > 0)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $unreadBadge }}</span>
                        @endif
                    </a>
                    <a href="{{ route('home') }}" class="btn btn-sm btn-outline-primary d-none d-sm-inline-flex align-items-center gap-1">
                        <i class="bi bi-globe"></i> Public Website
                    </a>
                    <span class="small fw-semibold text-muted d-none d-lg-inline">{{ auth()->user()->name }}</span>
                </div>
            </header>

            <main class="p-3 p-md-4 flex-grow-1">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show alert-auto-dismiss rounded-3" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show alert-auto-dismiss rounded-3" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show rounded-3" role="alert">
                        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-octagon-fill me-2"></i>Please fix the following validation errors:</div>
                        <ul class="mb-0 small ps-3">
                            @foreach($errors->all() as $validationError)
                                <li>{{ $validationError }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</div>

<!-- Mobile Offcanvas Sidebar (Full Parity with Desktop Sidebar) -->
<div class="offcanvas offcanvas-start mc-sidebar-admin text-white" tabindex="-1" id="adminMobileNav">
    <div class="offcanvas-header border-bottom border-secondary border-opacity-25">
        <h5 class="offcanvas-title text-white d-flex align-items-center gap-2">
            <x-clinic-logo :size="30" />
            <span class="text-truncate">{{ Str::limit($clinicSettings['clinic_name'] ?? 'Medicare Admin', 20, '') }}</span>
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close menu"></button>
    </div>
    <div class="offcanvas-body mc-sidebar mc-sidebar-admin">
        <nav class="nav flex-column">
            @if(config('medicare.mode') === 'central' && auth()->user()?->hasPermission('clinics.manage'))
                <a class="nav-link {{ request()->routeIs('central.clinics.*') ? 'active' : '' }}" href="{{ route('central.clinics.index') }}"><i class="bi bi-buildings text-warning"></i> Clinic Instances</a>
            @endif
            <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2"></i> Overview</a>
            <a class="nav-link {{ request()->routeIs('reception.*') ? 'active' : '' }}" href="{{ route('reception.dashboard') }}"><i class="bi bi-person-vcard text-success"></i> Reception Desk</a>
            <a class="nav-link {{ request()->routeIs('nurse.*') ? 'active' : '' }}" href="{{ route('nurse.dashboard') }}"><i class="bi bi-clipboard2-pulse text-info"></i> Nurse Desk</a>
            <a class="nav-link {{ request()->routeIs('doctor.*') ? 'active' : '' }}" href="{{ route('doctor.dashboard') }}"><i class="bi bi-clipboard2-heart text-warning"></i> Doctor Desk</a>

            <div class="text-uppercase text-white-50 fw-bold px-2 pt-3 pb-1 d-flex align-items-center gap-1" style="font-size: 0.68rem;"><i class="bi bi-gear"></i> 1. Clinic Setup</div>
            <a class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}"><i class="bi bi-sliders"></i> Clinic Settings &amp; Theme</a>
            <a class="nav-link {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}" href="{{ route('admin.roles.index') }}"><i class="bi bi-shield-lock"></i> Roles &amp; Permissions</a>
            <a class="nav-link {{ request()->routeIs('admin.departments.index') ? 'active' : '' }}" href="{{ route('admin.departments.index') }}"><i class="bi bi-diagram-3"></i> Departments</a>
            <a class="nav-link {{ request()->routeIs('admin.specializations.*') ? 'active' : '' }}" href="{{ route('admin.specializations.index') }}"><i class="bi bi-bookmark-star"></i> Specializations</a>
            <a class="nav-link {{ request()->routeIs('admin.rooms.*') ? 'active' : '' }}" href="{{ route('admin.rooms.index') }}"><i class="bi bi-door-open"></i> Rooms / Wards / Beds</a>
            <a class="nav-link {{ request()->routeIs('admin.services.*') ? 'active' : '' }}" href="{{ route('admin.services.index') }}"><i class="bi bi-bandaid"></i> Services</a>

            <div class="text-uppercase text-white-50 fw-bold px-2 pt-3 pb-1 d-flex align-items-center gap-1" style="font-size: 0.68rem;"><i class="bi bi-box-seam"></i> 2. Catalogs &amp; Inventory</div>
            <a class="nav-link {{ request()->routeIs('admin.suppliers.*') ? 'active' : '' }}" href="{{ route('admin.suppliers.index') }}"><i class="bi bi-truck"></i> Suppliers</a>
            <a class="nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}" href="{{ route('admin.categories.index') }}"><i class="bi bi-tags"></i> Categories</a>
            <a class="nav-link {{ request()->routeIs('pharmacy.inventory') ? 'active' : '' }}" href="{{ route('pharmacy.inventory') }}"><i class="bi bi-capsule-pill"></i> Medicines &amp; Stock</a>
            <a class="nav-link {{ request()->routeIs('admin.products.*') ? 'active' : '' }}" href="{{ route('admin.products.index') }}"><i class="bi bi-capsule"></i> Store Products</a>
            <a class="nav-link {{ request()->routeIs('lab.catalog') ? 'active' : '' }}" href="{{ route('lab.catalog') }}"><i class="bi bi-list-check"></i> Lab Tests</a>

            <div class="text-uppercase text-white-50 fw-bold px-2 pt-3 pb-1 d-flex align-items-center gap-1" style="font-size: 0.68rem;"><i class="bi bi-people"></i> 3. Staff &amp; Doctors</div>
            <a class="nav-link {{ request()->routeIs('admin.nurses.*') ? 'active' : '' }}" href="{{ route('admin.nurses.index') }}"><i class="bi bi-heart-pulse"></i> Nurses</a>
            <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}"><i class="bi bi-person-gear"></i> All Staff &amp; Salaries</a>
            <a class="nav-link {{ request()->routeIs('admin.doctors.index', 'admin.doctors.create', 'admin.doctors.edit') ? 'active' : '' }}" href="{{ route('admin.doctors.index') }}"><i class="bi bi-person-badge"></i> Doctors</a>
            <a class="nav-link {{ request()->routeIs('admin.departments.heads') ? 'active' : '' }}" href="{{ route('admin.departments.heads') }}"><i class="bi bi-award"></i> Department Heads</a>
            <a class="nav-link {{ request()->routeIs('admin.doctors.schedules*') ? 'active' : '' }}" href="{{ route('admin.doctors.schedules') }}"><i class="bi bi-calendar-week"></i> Doctor Schedules</a>

            <div class="text-uppercase text-white-50 fw-bold px-2 pt-3 pb-1 d-flex align-items-center gap-1" style="font-size: 0.68rem;"><i class="bi bi-clipboard2-pulse"></i> 4. Clinical &amp; Orders</div>
            <a class="nav-link {{ request()->routeIs('clinic.patients.*') ? 'active' : '' }}" href="{{ route('clinic.patients.index') }}"><i class="bi bi-folder2-open"></i> Patient EMR</a>
            <a class="nav-link {{ request()->routeIs('admin.patients.*') ? 'active' : '' }}" href="{{ route('admin.patients.index') }}"><i class="bi bi-people"></i> Patient Accounts</a>
            <a class="nav-link {{ request()->routeIs('admin.appointments.*') ? 'active' : '' }}" href="{{ route('admin.appointments.index') }}"><i class="bi bi-calendar2-week"></i> Appointments</a>
            <a class="nav-link {{ request()->routeIs('admin.queue.*') ? 'active' : '' }}" href="{{ route('admin.queue.index') }}"><i class="bi bi-ticket-perforated"></i> Today's Queue</a>
            <a class="nav-link {{ request()->routeIs('admin.visits.*') ? 'active' : '' }}" href="{{ route('admin.visits.index') }}"><i class="bi bi-file-earmark-medical"></i> Visits &amp; Rx</a>
            <a class="nav-link {{ request()->routeIs('clinic.orders.*') ? 'active' : '' }}" href="{{ route('clinic.orders.index') }}"><i class="bi bi-clipboard2-check"></i> Doctor Orders</a>
            <a class="nav-link {{ request()->routeIs('pharmacy.dashboard') ? 'active' : '' }}" href="{{ route('pharmacy.dashboard') }}"><i class="bi bi-prescription2"></i> Pharmacy Desk</a>
            <a class="nav-link {{ request()->routeIs('lab.dashboard', 'lab.orders.*') ? 'active' : '' }}" href="{{ route('lab.dashboard') }}"><i class="bi bi-eyedropper"></i> Lab Orders</a>
            <a class="nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}" href="{{ route('admin.orders.index') }}"><i class="bi bi-box-seam"></i> Store Orders</a>

            <div class="text-uppercase text-white-50 fw-bold px-2 pt-3 pb-1 d-flex align-items-center gap-1" style="font-size: 0.68rem;"><i class="bi bi-receipt"></i> 5. Billing, Reports &amp; System</div>
            <a class="nav-link {{ request()->routeIs('billing.*') ? 'active' : '' }}" href="{{ route('billing.dashboard') }}"><i class="bi bi-receipt"></i> Invoices &amp; Payments</a>
            <a class="nav-link {{ request()->routeIs('admin.payments.*') ? 'active' : '' }}" href="{{ route('admin.payments.index') }}"><i class="bi bi-credit-card"></i> Online Payments</a>
            <a class="nav-link {{ request()->routeIs('admin.expenses.*') ? 'active' : '' }}" href="{{ route('admin.expenses.index') }}"><i class="bi bi-wallet2"></i> Expenses</a>
            <a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}"><i class="bi bi-graph-up-arrow"></i> Reports &amp; CSV</a>
            <a class="nav-link {{ request()->routeIs('admin.audit-logs.*') ? 'active' : '' }}" href="{{ route('admin.audit-logs.index') }}"><i class="bi bi-journal-text"></i> Audit Logs</a>
            <a class="nav-link {{ request()->routeIs('admin.testimonials.*') ? 'active' : '' }}" href="{{ route('admin.testimonials.index') }}"><i class="bi bi-chat-quote"></i> Testimonials</a>
            <a class="nav-link {{ request()->routeIs('admin.messages.*') ? 'active' : '' }}" href="{{ route('admin.messages.index') }}"><i class="bi bi-envelope"></i> Contact Messages</a>
            <a class="nav-link {{ request()->routeIs('admin.profile*') ? 'active' : '' }}" href="{{ route('admin.profile') }}"><i class="bi bi-person-circle"></i> Profile</a>
            <a class="nav-link text-info" href="{{ route('home') }}"><i class="bi bi-box-arrow-up-right"></i> Public Website</a>
            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button type="submit" class="nav-link w-100 text-start border-0 bg-transparent text-danger">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </button>
            </form>
        </nav>
    </div>
</div>

<!-- Phone & Tablet Admin Bottom Navigation Bar -->
<nav class="mc-bottom-nav mc-bottom-nav-dark d-md-none" aria-label="Clinic Mobile Navigation">
    <a href="{{ route('admin.queue.index') }}" class="{{ request()->routeIs('admin.queue.*') ? 'active' : '' }}">
        <i class="bi bi-clipboard2-pulse-fill"></i>
        <span>Queue</span>
    </a>
    <a href="{{ route('admin.visits.index') }}" class="{{ request()->routeIs('admin.visits.*') ? 'active' : '' }}">
        <i class="bi bi-capsule-pill"></i>
        <span>Visits</span>
    </a>
    <a href="{{ route('admin.appointments.index') }}" class="{{ request()->routeIs('admin.appointments.*') ? 'active' : '' }}">
        <i class="bi bi-calendar2-week-fill"></i>
        <span>Appts</span>
    </a>
    <a href="{{ route('clinic.patients.index') }}" class="{{ request()->routeIs('clinic.patients.*') ? 'active' : '' }}">
        <i class="bi bi-people-fill"></i>
        <span>Patients</span>
    </a>
    <button type="button" data-bs-toggle="offcanvas" data-bs-target="#adminMobileNav">
        <i class="bi bi-grid-fill"></i>
        <span>Menu</span>
    </button>
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/medicare.js') }}?v=4"></script>
@stack('scripts')
</body>
</html>
