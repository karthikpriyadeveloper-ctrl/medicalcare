@extends('layouts.app')

@section('title', 'Login - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic'))

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="mc-card p-4 p-md-5">
                <div class="text-center mb-4">
                    <x-clinic-logo :size="52" class="mx-auto mb-3" />
                    <h3 class="mb-1">Welcome Back</h3>
                    <p class="small text-muted mb-0">Sign in to manage your appointments, orders, and health profile.</p>
                </div>

                <form action="{{ route('login.post') }}" method="POST" id="clinicLoginForm">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Phone Number or Email Address</label>
                        <input type="text"
                               name="login"
                               id="loginIdentifier"
                               value="{{ old('login', old('email')) }}"
                               placeholder="Enter phone number or email"
                               class="form-control form-control-lg @if($errors->has('login') || $errors->has('email')) is-invalid @endif"
                               required
                               autofocus>
                        @error('login') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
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
                            placeholder="Enter your password"
                            :required="true"
                        />
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" checked>
                        <label class="form-check-label small" for="remember">Keep me signed in on this phone / tablet</label>
                    </div>

                    <button type="submit" class="btn mc-btn-primary w-100 py-2 mb-3">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                    </button>

                    <div class="text-center small text-muted">
                        New Patient?
                        <a href="{{ route('register') }}" class="fw-semibold text-decoration-none">Create Account</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
