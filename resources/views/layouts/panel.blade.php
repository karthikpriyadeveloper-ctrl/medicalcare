<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $authUser = auth()->user();
        $resolvedRole = $panelRole ?? ($authUser?->role?->value ?? 'doctor');
        $isNurse = $resolvedRole === 'nurse';
        $isDoctor = $resolvedRole === 'doctor';
        $panelMeta = match ($resolvedRole) {
            'nurse' => ['title' => 'Nurse Panel', 'badge' => 'NURSE', 'badgeClass' => 'bg-success', 'icon' => 'bi-heart-pulse', 'bg' => '#0f3d3e', 'theme' => '#0f766e', 'home' => route('nurse.dashboard')],
            'doctor' => ['title' => 'Doctor Panel', 'badge' => 'DOCTOR', 'badgeClass' => 'bg-primary', 'icon' => 'bi-stethoscope', 'bg' => '#0c2238', 'theme' => '#0b63ce', 'home' => route('doctor.dashboard')],
            'receptionist' => ['title' => 'Reception Desk', 'badge' => 'RECEPTION', 'badgeClass' => 'bg-warning text-dark', 'icon' => 'bi-person-vcard', 'bg' => '#1e293b', 'theme' => '#1e293b', 'home' => route('reception.dashboard')],
            'pharmacist' => ['title' => 'Pharmacy Desk', 'badge' => 'PHARMACY', 'badgeClass' => 'bg-info text-dark', 'icon' => 'bi-capsule-pill', 'bg' => '#11383f', 'theme' => '#0e7490', 'home' => route('pharmacy.dashboard')],
            'lab_technician' => ['title' => 'Laboratory Desk', 'badge' => 'LAB', 'badgeClass' => 'bg-danger', 'icon' => 'bi-microscope', 'bg' => '#2b193d', 'theme' => '#6d28d9', 'home' => route('lab.dashboard')],
            'accountant' => ['title' => 'Billing & Accounts', 'badge' => 'ACCOUNTS', 'badgeClass' => 'bg-primary', 'icon' => 'bi-receipt', 'bg' => '#172554', 'theme' => '#1d4ed8', 'home' => route('billing.dashboard')],
            default => ['title' => 'Clinic Console', 'badge' => 'STAFF', 'badgeClass' => 'bg-secondary', 'icon' => 'bi-hospital', 'bg' => '#0c2238', 'theme' => '#0c2238', 'home' => $authUser?->isAdmin() || $authUser?->isSuperAdmin() ? route('admin.dashboard') : route('home')],
        };
    @endphp
    <meta name="theme-color" content="{{ $panelMeta['theme'] }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/clinic-app-icon.svg') }}">
    <title>@yield('title', ($clinicSettings['clinic_name'] ?? 'Medicare Family Clinic'))</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/medicare.css') }}?v=2" rel="stylesheet">
    @stack('styles')
</head>
<body class="mc-has-bottom-nav">
<x-global-loader />
<div class="container-fluid p-0">
    <div class="row g-0 min-vh-100">
        <!-- Role-Aware Sidebar -->
        <aside class="col-lg-2 col-md-3 mc-sidebar mc-sidebar-admin p-3 d-none d-md-flex flex-column" style="background: {{ $panelMeta['bg'] }};">
            <a href="{{ $panelMeta['home'] }}" class="d-flex align-items-center gap-2 text-white text-decoration-none mb-4 px-2 pt-1">
                <span class="mc-brand-icon" style="width: 38px; height: 38px;"><i class="bi {{ $panelMeta['icon'] }}"></i></span>
                <div>
                    <div class="fw-bold lh-1">{{ Str::limit($clinicSettings['clinic_name'] ?? 'Medicare Clinic', 16, '') }}</div>
                    <small class="text-info fw-semibold">{{ $panelMeta['title'] }}</small>
                </div>
            </a>

            <nav class="nav flex-column flex-grow-1 gap-1">
                @if($isNurse)
                    <a class="nav-link {{ request()->routeIs('nurse.dashboard', 'nurse.orders.*') ? 'active' : '' }}" href="{{ route('nurse.dashboard') }}">
                        <i class="bi bi-clipboard2-pulse"></i> Clinic Desk
                        <span id="nurseSidebarBadge" class="badge bg-danger rounded-pill ms-auto d-none">0</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('nurse.appointments') ? 'active' : '' }}" href="{{ route('nurse.appointments') }}">
                        <i class="bi bi-calendar2-check"></i> Appointments
                    </a>
                    <a class="nav-link {{ request()->routeIs('nurse.history') ? 'active' : '' }}" href="{{ route('nurse.history') }}">
                        <i class="bi bi-clock-history"></i> Patient History
                    </a>
                    <a class="nav-link {{ request()->routeIs('nurse.staff') ? 'active' : '' }}" href="{{ route('nurse.staff') }}">
                        <i class="bi bi-people"></i> Doctors &amp; Nurses
                    </a>
                @elseif($isDoctor)
                    <a class="nav-link {{ request()->routeIs('doctor.dashboard', 'doctor.consult*') ? 'active' : '' }}" href="{{ route('doctor.dashboard') }}">
                        <i class="bi bi-person-lines-fill"></i> Waiting Patients
                        <span id="doctorSidebarBadge" class="badge bg-warning text-dark rounded-pill ms-auto d-none">0</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('doctor.history') ? 'active' : '' }}" href="{{ route('doctor.history') }}">
                        <i class="bi bi-clock-history"></i> Patient History
                    </a>
                    <a class="nav-link {{ request()->routeIs('doctor.appointments') ? 'active' : '' }}" href="{{ route('doctor.appointments') }}">
                        <i class="bi bi-calendar2-check"></i> Appointments
                    </a>
                    <a class="nav-link {{ request()->routeIs('doctor.staff') ? 'active' : '' }}" href="{{ route('doctor.staff') }}">
                        <i class="bi bi-people"></i> Doctors &amp; Nurses
                    </a>
                @endif

                @if($authUser?->isReceptionist())
                    <a class="nav-link {{ request()->routeIs('reception.*') ? 'active' : '' }}" href="{{ route('reception.dashboard') }}"><i class="bi bi-person-vcard"></i> Reception Desk</a>
                @endif
                @can('patients.view')
                    <a class="nav-link {{ request()->routeIs('clinic.patients.*') ? 'active' : '' }}" href="{{ route('clinic.patients.index') }}"><i class="bi bi-folder2-open"></i> Patient EMR Charts</a>
                @endcan
                @can('doctor_orders.view')
                    <a class="nav-link {{ request()->routeIs('clinic.orders.*') ? 'active' : '' }}" href="{{ route('clinic.orders.index') }}"><i class="bi bi-clipboard2-check"></i> Doctor Orders</a>
                @endcan
                @can('pharmacy.view')
                    <a class="nav-link {{ request()->routeIs('pharmacy.dashboard') ? 'active' : '' }}" href="{{ route('pharmacy.dashboard') }}"><i class="bi bi-capsule-pill"></i> Pharmacy Desk</a>
                    <a class="nav-link {{ request()->routeIs('pharmacy.inventory') ? 'active' : '' }}" href="{{ route('pharmacy.inventory') }}"><i class="bi bi-boxes"></i> Medicine Stock</a>
                @endcan
                @can('lab.view')
                    <a class="nav-link {{ request()->routeIs('lab.dashboard', 'lab.orders.*') ? 'active' : '' }}" href="{{ route('lab.dashboard') }}"><i class="bi bi-microscope"></i> Lab Queue</a>
                    <a class="nav-link {{ request()->routeIs('lab.catalog') ? 'active' : '' }}" href="{{ route('lab.catalog') }}"><i class="bi bi-list-check"></i> Lab Catalog</a>
                @endcan
                @can('invoices.view')
                    <a class="nav-link {{ request()->routeIs('billing.*') ? 'active' : '' }}" href="{{ route('billing.dashboard') }}"><i class="bi bi-receipt"></i> Billing &amp; Invoices</a>
                @endcan
                @can('reports.view')
                    <a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}"><i class="bi bi-graph-up-arrow"></i> Reports</a>
                @endcan
                <a class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}" href="{{ route('notifications.index') }}"><i class="bi bi-bell"></i> Notifications</a>

                @if($authUser?->isAdmin() || $authUser?->isSuperAdmin())
                    <hr class="border-secondary border-opacity-25 my-2">
                    <a class="nav-link text-info" href="{{ route('admin.dashboard') }}">
                        <i class="bi bi-speedometer2"></i> Admin Console
                    </a>
                @endif
            </nav>

            <div class="pt-3 border-top border-secondary border-opacity-25">
                <a href="{{ route('home') }}" class="nav-link text-info"><i class="bi bi-globe"></i> Clinic Website</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="nav-link w-100 text-start border-0 bg-transparent text-danger">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Workspace -->
        <div class="col-lg-10 col-md-9 d-flex flex-column bg-light">
            <header class="bg-white border-bottom px-3 px-md-4 py-3 d-flex justify-content-between align-items-center sticky-top">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge {{ $panelMeta['badgeClass'] }} px-2 py-1 d-md-none">{{ $panelMeta['badge'] }}</span>
                    <h5 class="mb-0 fw-bold">@yield('page-title', $panelMeta['title'])</h5>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-outline-secondary position-relative" title="Notifications">
                        <i class="bi bi-bell"></i>
                        @php($panelUnread = $authUser?->unreadNotifications()->count() ?? 0)
                        @if($panelUnread > 0)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $panelUnread }}</span>
                        @endif
                    </a>
                    <span class="small fw-semibold text-muted d-none d-sm-inline">{{ $authUser?->name }}</span>
                    <form method="POST" action="{{ route('logout') }}" class="d-md-none">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-box-arrow-right"></i></button>
                    </form>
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

<!-- Phone & Tablet Bottom Navigation -->
<nav class="mc-bottom-nav mc-bottom-nav-dark d-md-none" style="background: {{ $panelMeta['bg'] }};" aria-label="Panel Mobile Navigation">
    @if($isNurse)
        <a href="{{ route('nurse.dashboard') }}" class="{{ request()->routeIs('nurse.dashboard', 'nurse.orders.*') ? 'active' : '' }}">
            <i class="bi bi-clipboard2-pulse-fill"></i><span>Desk</span>
        </a>
        <a href="{{ route('nurse.appointments') }}" class="{{ request()->routeIs('nurse.appointments') ? 'active' : '' }}">
            <i class="bi bi-calendar2-check-fill"></i><span>Appts</span>
        </a>
        <a href="{{ route('nurse.history') }}" class="{{ request()->routeIs('nurse.history') ? 'active' : '' }}">
            <i class="bi bi-clock-history"></i><span>History</span>
        </a>
        <a href="{{ route('clinic.orders.index') }}" class="{{ request()->routeIs('clinic.orders.*') ? 'active' : '' }}">
            <i class="bi bi-clipboard2-check-fill"></i><span>Orders</span>
        </a>
    @elseif($isDoctor)
        <a href="{{ route('doctor.dashboard') }}" class="{{ request()->routeIs('doctor.dashboard', 'doctor.consult*') ? 'active' : '' }}">
            <i class="bi bi-person-lines-fill"></i><span>Waiting</span>
        </a>
        <a href="{{ route('doctor.history') }}" class="{{ request()->routeIs('doctor.history') ? 'active' : '' }}">
            <i class="bi bi-clock-history"></i><span>History</span>
        </a>
        <a href="{{ route('clinic.orders.index') }}" class="{{ request()->routeIs('clinic.orders.*') ? 'active' : '' }}">
            <i class="bi bi-clipboard2-check-fill"></i><span>Orders</span>
        </a>
        <a href="{{ route('clinic.patients.index') }}" class="{{ request()->routeIs('clinic.patients.*') ? 'active' : '' }}">
            <i class="bi bi-folder2-open"></i><span>EMR</span>
        </a>
    @else
        <a href="{{ $panelMeta['home'] }}" class="active">
            <i class="bi {{ $panelMeta['icon'] }}"></i><span>Home</span>
        </a>
        @can('patients.view')
            <a href="{{ route('clinic.patients.index') }}" class="{{ request()->routeIs('clinic.patients.*') ? 'active' : '' }}">
                <i class="bi bi-folder2-open"></i><span>Patients</span>
            </a>
        @endcan
        <a href="{{ route('notifications.index') }}" class="{{ request()->routeIs('notifications.*') ? 'active' : '' }}">
            <i class="bi bi-bell-fill"></i><span>Alerts</span>
        </a>
    @endif
    @if($authUser?->isAdmin() || $authUser?->isSuperAdmin())
        <a href="{{ route('admin.dashboard') }}">
            <i class="bi bi-speedometer2"></i><span>Admin</span>
        </a>
    @endif
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/medicare.js') }}?v=3"></script>
@stack('scripts')
</body>
</html>
