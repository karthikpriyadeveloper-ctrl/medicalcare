@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-3">
            <div class="mc-card p-3 sticky-top" style="top: 84px;">
                <div class="d-flex align-items-center gap-3 p-2 mb-3 border-bottom pb-3">
                    <div class="mc-icon-box rounded-circle" style="width: 48px; height: 48px;">
                        <i class="bi bi-person-heart"></i>
                    </div>
                    <div class="overflow-hidden">
                        <div class="fw-bold text-truncate">{{ auth()->user()->name }}</div>
                        <div class="small text-muted text-truncate">{{ auth()->user()->email }}</div>
                    </div>
                </div>
                <nav class="nav flex-column mc-sidebar border-0 min-vh-0" style="min-height: auto;">
                    <a class="nav-link {{ request()->routeIs('patient.dashboard') ? 'active' : '' }}" href="{{ route('patient.dashboard') }}">
                        <i class="bi bi-grid-1x2"></i> My Dashboard
                    </a>
                    <a class="nav-link {{ request()->routeIs('patient.history*') ? 'active' : '' }}" href="{{ route('patient.history') }}">
                        <i class="bi bi-file-earmark-medical"></i> History, Tablets &amp; Bills
                    </a>
                    <a class="nav-link {{ request()->routeIs('patient.appointments*') ? 'active' : '' }}" href="{{ route('patient.appointments') }}">
                        <i class="bi bi-calendar2-check"></i> My Appointments
                    </a>
                    <a class="nav-link {{ request()->routeIs('patient.staff') ? 'active' : '' }}" href="{{ route('patient.staff') }}">
                        <i class="bi bi-people"></i> Doctors &amp; Nurses
                    </a>
                    <a class="nav-link {{ request()->routeIs('patient.profile*') ? 'active' : '' }}" href="{{ route('patient.profile') }}">
                        <i class="bi bi-person-gear"></i> My Profile
                    </a>
                    <hr class="my-2">
                    <a class="nav-link" href="{{ route('appointments.create') }}">
                        <i class="bi bi-plus-circle"></i> Book Appointment
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="mt-2">
                        @csrf
                        <button type="submit" class="nav-link w-100 text-start border-0 bg-transparent text-danger">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </button>
                    </form>
                </nav>
            </div>
        </div>
        <div class="col-lg-9">
            @yield('dashboard-content')
        </div>
    </div>
</div>
@endsection
