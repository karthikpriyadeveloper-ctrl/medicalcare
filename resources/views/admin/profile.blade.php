@extends('layouts.admin')

@section('title', 'Admin Profile - Medicare Admin')
@section('page-title', 'Admin Profile')

@section('content')
<div class="row g-4">
    <div class="col-lg-6">
        <div class="mc-card p-4">
            <h5 class="mb-3">Account Information</h5>
            <form action="{{ route('admin.profile.update') }}" method="POST">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label class="form-label fw-semibold">Name</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Email</label>
                    <input type="email" value="{{ $user->email }}" class="form-control" disabled>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control">
                </div>
                <button type="submit" class="btn mc-btn-primary">Update Profile</button>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="mc-card p-4">
            <h5 class="mb-3">Change Admin Password</h5>
            <form action="{{ route('admin.profile.password') }}" method="POST">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label class="form-label fw-semibold">Current Password</label>
                    <x-password-input name="current_password" autocomplete="current-password" :required="true" />
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">New Password</label>
                    <x-password-input name="password" autocomplete="new-password" :required="true" />
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Confirm Password</label>
                    <x-password-input name="password_confirmation" autocomplete="new-password" :required="true" :show-error="false" />
                </div>
                <button type="submit" class="btn btn-outline-primary">Change Password</button>
            </form>
        </div>
    </div>
</div>
@endsection
