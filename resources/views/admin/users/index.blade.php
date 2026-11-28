@extends('layouts.admin')

@section('title', 'Staff & Users - Medicare Clinic')
@section('page-title', 'Staff & User Management')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h5 class="mb-0 fw-bold">Clinic Users &amp; Role Accounts</h5>
        <p class="text-muted small mb-0">Manage Clinic Admin, Doctors, Nurses, Receptionists, Pharmacists, Accountants, and Lab Technicians.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-shield-lock me-1"></i> Role Permissions
        </a>
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-person-plus-fill me-1"></i> Add Staff User
        </a>
    </div>
</div>

<div class="mc-card p-3 p-md-4 mb-4">
    <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small fw-semibold mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Name, email, or phone...">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Role</label>
            <select name="role" class="form-select form-select-sm">
                <option value="">All Roles</option>
                @foreach($staffRoles as $roleOption)
                    <option value="{{ $roleOption->value }}" @selected(request('role') === $roleOption->value)>{{ $roleOption->label() }}</option>
                @endforeach
                <option value="patient" @selected(request('role') === 'patient')>Patient</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-search me-1"></i>Filter</button>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="mc-card overflow-hidden">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Name</th>
                    <th>Contact</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $userItem)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $userItem->name }}</div>
                            @if($userItem->id === auth()->id())
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">You</span>
                            @endif
                        </td>
                        <td class="small">
                            <div>{{ $userItem->email }}</div>
                            <div class="text-muted">{{ $userItem->phone ?? '—' }}</div>
                        </td>
                        <td>
                            <span class="badge {{ $userItem->role->badgeClass() }}">{{ $userItem->role->label() }}</span>
                        </td>
                        <td>
                            @if($userItem->is_active)
                                <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">Active</span>
                            @else
                                <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle">Inactive</span>
                            @endif
                        </td>
                        <td class="small text-muted">{{ $userItem->created_at?->format('d M Y') }}</td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('admin.users.edit', $userItem) }}" class="btn btn-sm btn-outline-primary" title="Edit User">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                @if($userItem->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.users.toggle', $userItem) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-{{ $userItem->is_active ? 'warning' : 'success' }}" title="Toggle Status">
                                            <i class="bi bi-{{ $userItem->is_active ? 'pause-circle' : 'play-circle' }}"></i>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.users.destroy', $userItem) }}" onsubmit="return confirm('Remove this user account?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete User">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">No user accounts found matching your filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($users->hasPages())
        <div class="p-3 border-top">
            {{ $users->links() }}
        </div>
    @endif
</div>
@endsection
