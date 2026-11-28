@extends('layouts.admin')

@section('title', 'Roles & Permissions - Medicare Clinic')
@section('page-title', 'Roles & Permissions Matrix')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h5 class="mb-0 fw-bold">Clinic Role-Based Access Control (RBAC)</h5>
        <p class="text-muted small mb-0">Configure module-level permissions for each staff role in this clinic.</p>
    </div>
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-people me-1"></i> Back to Staff Users
    </a>
</div>

<div class="row g-4">
    @foreach($roles as $role)
        @php
            $assignedSlugs = $role->permissions->pluck('slug')->all();
            $isLockedAdmin = $role->slug === 'admin';
        @endphp
        <div class="col-12">
            <div class="mc-card p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h6 class="mb-0 fw-bold">
                            {{ $role->name }}
                            <span class="badge bg-light text-dark border ms-2">{{ $role->users_count }} users</span>
                        </h6>
                        <small class="text-muted">{{ $role->description }}</small>
                    </div>
                    @if($isLockedAdmin)
                        <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle">Full Clinic Access (Locked)</span>
                    @endif
                </div>

                <form method="POST" action="{{ route('admin.roles.update', $role) }}">
                    @csrf
                    @method('PUT')

                    <div class="row g-3">
                        @foreach($permissionsByModule as $moduleName => $modulePermissions)
                            <div class="col-md-6 col-xl-4">
                                <div class="border rounded-3 p-3 h-100 bg-light">
                                    <div class="small fw-bold text-uppercase text-primary mb-2">{{ $moduleName }}</div>
                                    @foreach($modulePermissions as $perm)
                                        <div class="form-check mb-1">
                                            <input
                                                class="form-check-input"
                                                type="checkbox"
                                                name="permissions[]"
                                                value="{{ $perm->slug }}"
                                                id="role_{{ $role->id }}_{{ $perm->id }}"
                                                @checked($isLockedAdmin || in_array($perm->slug, $assignedSlugs, true))
                                                @disabled($isLockedAdmin)
                                            >
                                            <label class="form-check-label small" for="role_{{ $role->id }}_{{ $perm->id }}" title="{{ $perm->description }}">
                                                {{ $perm->name }}
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @unless($isLockedAdmin)
                        <div class="mt-3 text-end">
                            <button type="submit" class="btn btn-primary btn-sm px-4">
                                <i class="bi bi-save me-1"></i> Save {{ $role->name }} Permissions
                            </button>
                        </div>
                    @endunless
                </form>
            </div>
        </div>
    @endforeach
</div>
@endsection
