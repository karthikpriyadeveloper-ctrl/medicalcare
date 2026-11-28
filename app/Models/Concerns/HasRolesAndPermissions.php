<?php

namespace App\Models\Concerns;

use App\Enums\UserRole;
use App\Models\Role;
use App\Services\RbacService;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Schema;

trait HasRolesAndPermissions
{
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_role');
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(UserRole::SuperAdmin);
    }

    public function isClinicAdmin(): bool
    {
        return $this->hasRole(UserRole::Admin);
    }

    public function isReceptionist(): bool
    {
        return $this->hasRole(UserRole::Receptionist);
    }

    public function isPharmacist(): bool
    {
        return $this->hasRole(UserRole::Pharmacist);
    }

    public function isAccountant(): bool
    {
        return $this->hasRole(UserRole::Accountant);
    }

    public function isLabTechnician(): bool
    {
        return $this->hasRole(UserRole::LabTechnician);
    }

    public function isStaff(): bool
    {
        return $this->role instanceof UserRole
            ? $this->role->isStaff()
            : $this->role !== UserRole::Patient->value;
    }

    /**
     * @param  string|UserRole|list<string|UserRole>  $roles
     */
    public function hasRole(string|UserRole|array $roles): bool
    {
        $targets = array_map(
            fn (string|UserRole $role): string => $role instanceof UserRole ? $role->value : $role,
            is_array($roles) ? $roles : [$roles]
        );

        $primarySlug = $this->role instanceof UserRole ? $this->role->value : (string) $this->role;

        if (in_array($primarySlug, $targets, true)) {
            return true;
        }

        if ($this->relationLoaded('roles')) {
            return $this->roles->contains(fn (Role $role): bool => in_array($role->slug, $targets, true));
        }

        if (! Schema::hasTable('user_role')) {
            return false;
        }

        return $this->roles()->whereIn('slug', $targets)->exists();
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($permissionSlug === 'clinics.manage') {
            return false;
        }

        if ($this->isAdmin()) {
            return true;
        }

        if (Schema::hasTable('roles') && Schema::hasTable('permissions') && Schema::hasTable('role_permission')) {
            $hasDbRolePivot = $this->relationLoaded('roles')
                ? $this->roles->isNotEmpty()
                : $this->roles()->exists();

            if ($hasDbRolePivot) {
                if ($this->relationLoaded('roles') && $this->roles->every(fn (Role $r): bool => $r->relationLoaded('permissions'))) {
                    return $this->roles->contains(
                        fn (Role $role): bool => $role->permissions->contains('slug', $permissionSlug)
                    );
                }

                return $this->roles()
                    ->whereHas('permissions', fn ($q) => $q->where('slug', $permissionSlug))
                    ->exists();
            }

            $primarySlug = $this->role instanceof UserRole ? $this->role->value : (string) $this->role;
            $roleRecord = Role::query()->where('slug', $primarySlug)->first();
            if ($roleRecord) {
                return $roleRecord->permissions()->where('slug', $permissionSlug)->exists();
            }
        }

        $primarySlug = $this->role instanceof UserRole ? $this->role->value : (string) $this->role;

        return in_array($permissionSlug, RbacService::defaultPermissionsForRole($primarySlug), true);
    }

    /**
     * @param  list<string>  $permissions
     */
    public function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    public function syncPrimaryRole(UserRole $role): void
    {
        $this->update(['role' => $role]);

        if (Schema::hasTable('roles') && Schema::hasTable('user_role')) {
            $roleModel = Role::query()->where('slug', $role->value)->first();
            if ($roleModel) {
                $this->roles()->sync([$roleModel->id]);
            }
        }
    }
}
