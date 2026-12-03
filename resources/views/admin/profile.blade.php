@extends('layouts.admin')

@section('title', 'Admin Profile - Admin Panel')
@section('page-title', 'Admin Profile & Security')

@section('content')
<div class="row g-4">
    <div class="col-lg-6">
        <div class="mc-card p-4 h-100">
            <h5 class="mb-3">Administrator Details</h5>
            <form action="{{ route('admin.profile.update') }}" method="POST">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Login Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold">Phone Number</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control">
                </div>
                <button type="submit" class="btn mc-btn-primary">
                    <i class="bi bi-check-lg me-1"></i>Update Profile
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="mc-card p-4 h-100">
            <h5 class="mb-3">Change Admin Password</h5>
            <form action="{{ route('admin.profile.password') }}" method="POST">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label class="form-label fw-semibold">Current Password <span class="text-danger">*</span></label>
                    <x-password-input name="current_password" id="currentAdminPassword" autocomplete="current-password" :required="true" />
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">New Password <span class="text-danger">*</span></label>
                    <x-password-input name="password" id="newAdminPassword" autocomplete="new-password" :required="true" />
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold">Confirm New Password <span class="text-danger">*</span></label>
                    <x-password-input name="password_confirmation" id="confirmAdminPassword" autocomplete="new-password" :required="true" />
                </div>
                <button type="submit" class="btn btn-outline-primary rounded-3 fw-semibold">
                    <i class="bi bi-shield-lock me-1"></i>Update Password
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
