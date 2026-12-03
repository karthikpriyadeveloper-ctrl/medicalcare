@extends('layouts.app')

@section('title', 'Admin Login - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic'))
@section('meta_description', 'Secure administrator login for managing the clinic website, doctors, services, and appointment requests.')

@section('content')
<section class="py-5">
    <div class="container py-lg-4">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">
                <div class="mc-card p-4 p-md-5">
                    <div class="text-center mb-4">
                        <x-clinic-logo :size="56" class="mx-auto mb-3" />
                        <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill px-3 py-1 mb-2 fw-semibold">
                            <i class="bi bi-shield-lock me-1"></i> Administrator Portal
                        </span>
                        <h3 class="mb-1">Admin Sign In</h3>
                        <p class="small text-muted mb-0">Sign in with your clinic administrator account to manage website content and appointment requests.</p>
                    </div>

                    <form action="{{ route('login.post') }}" method="POST" id="clinicLoginForm">
                        @csrf
                        <div class="mb-3">
                            <label for="loginEmail" class="form-label fw-semibold">Administrator Email</label>
                            <input type="text"
                                   name="email"
                                   id="loginEmail"
                                   value="{{ old('email', old('login')) }}"
                                   placeholder="admin@medicareclinic.com"
                                   class="form-control form-control-lg @if($errors->has('email') || $errors->has('login')) is-invalid @endif"
                                   autocomplete="username"
                                   required
                                   autofocus>
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            @error('login') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <label for="loginPassword" class="form-label fw-semibold">Password</label>
                                <a href="{{ route('password.request') }}" class="small text-decoration-none">Forgot Password?</a>
                            </div>
                            <x-password-input
                                name="password"
                                id="loginPassword"
                                size="lg"
                                autocomplete="current-password"
                                placeholder="Enter administrator password"
                                :required="true"
                            />
                        </div>

                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember">
                            <label class="form-check-label small" for="remember">Keep me signed in on this device</label>
                        </div>

                        <button type="submit" class="btn mc-btn-primary w-100 py-2">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Sign In to Admin Panel
                        </button>
                    </form>

                    <div class="text-center mt-4 pt-3 border-top">
                        <a href="{{ route('home') }}" class="small text-decoration-none text-muted">
                            <i class="bi bi-arrow-left me-1"></i>Back to Public Clinic Website
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
