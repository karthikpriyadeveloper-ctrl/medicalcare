@extends('layouts.app')

@section('title', 'Login - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic'))

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="mc-card p-4 p-md-5">
                <div class="text-center mb-4">
                    <span class="mc-brand-icon mx-auto mb-3"><i class="bi bi-hospital"></i></span>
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
                               placeholder="e.g. 9810010002"
                               class="form-control form-control-lg @if($errors->has('login') || $errors->has('email')) is-invalid @endif"
                               required
                               autofocus>
                        @error('login') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <label class="form-label fw-semibold">Password</label>
                            <a href="{{ route('password.request') }}" class="small text-decoration-none">Forgot Password?</a>
                        </div>
                        <input type="password" name="password" id="loginPassword" class="form-control form-control-lg @error('password') is-invalid @enderror" required>
                        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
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

                <div class="mt-4 p-3 rounded-3 bg-light border small">
                    <div class="fw-bold text-primary mb-2"><i class="bi bi-phone me-1"></i> 1-Tap Panel Demo Login (Phone / Tablet)</div>
                    <div class="d-grid gap-1">
                        <button type="button" class="btn btn-sm btn-outline-success text-start demo-fill-btn" data-login="9810010002" data-pass="Nurse@1234">
                            <strong>Nurse Panel:</strong> <code>9810010002</code> / <code>Nurse@1234</code>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-primary text-start demo-fill-btn" data-login="9810010003" data-pass="Doctor@1234">
                            <strong>Doctor Panel:</strong> <code>9810010003</code> / <code>Doctor@1234</code>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary text-start demo-fill-btn" data-login="9820020002" data-pass="Patient@1234">
                            <strong>Patient Panel:</strong> <code>9820020002</code> / <code>Patient@1234</code>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-dark text-start demo-fill-btn" data-login="9810010001" data-pass="Admin@1234">
                            <strong>Clinic Admin:</strong> <code>9810010001</code> / <code>Admin@1234</code>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.demo-fill-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
        document.getElementById('loginIdentifier').value = btn.dataset.login;
        document.getElementById('loginPassword').value = btn.dataset.pass;
    });
});
</script>
@endpush
