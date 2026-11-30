@extends('layouts.app')

@section('title', 'Reset Password - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic'))

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="mc-card p-4 p-md-5">
                <h3 class="mb-2">Reset Password</h3>
                <p class="small text-muted mb-4">Choose a strong new password for your Medicare Clinic account.</p>

                <form action="{{ route('password.update') }}" method="POST">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email Address</label>
                        <input type="email" name="email" value="{{ old('email', $email) }}" class="form-control @error('email') is-invalid @enderror" required>
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">New Password</label>
                        <x-password-input name="password" autocomplete="new-password" placeholder="Enter new password" :required="true" />
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Confirm Password</label>
                        <x-password-input name="password_confirmation" autocomplete="new-password" placeholder="Confirm new password" :required="true" :show-error="false" />
                    </div>

                    <button type="submit" class="btn mc-btn-primary w-100">Reset Password</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
