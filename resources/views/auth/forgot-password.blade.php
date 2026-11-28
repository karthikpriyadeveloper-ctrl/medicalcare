@extends('layouts.app')

@section('title', 'Forgot Password - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic'))

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="mc-card p-4 p-md-5">
                <h3 class="mb-2">Forgot Your Password?</h3>
                <p class="small text-muted mb-4">Enter your registered email address and we will send you a secure password reset link.</p>

                <form action="{{ route('password.email') }}" method="POST">
                    @csrf
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Email Address</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <button type="submit" class="btn mc-btn-primary w-100 mb-3">Send Password Reset Link</button>
                    <div class="text-center small">
                        <a href="{{ route('login') }}" class="text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Back to Login</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
