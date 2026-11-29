<?php

namespace App\Models\Concerns;

use App\Enums\UserRole;
use App\Models\Role;
use App\Services\RbacService;
use App\Support\SchemaMemo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;

trait HasRolesAndPermissions
{
    /**
     * Request-scoped memoized pivot role slugs for this user instance.
     *
     * @var list<string>|null
     */
    private ?array $memoizedRoleSlugs = null;

    /**
     * Request-scoped memoized permission slug map (slug => true) for this user instance.
     *
     * @var array<string, bool>|null
     */
    private ?array $memoizedPermissionMap = null;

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

        if ($this->memoizedRoleSlugs === null) {
            if (! SchemaMemo::hasTable('user_role') || ! SchemaMemo::hasTable('roles')) {
                $this->memoizedRoleSlugs = [];
            } else {
                $this->memoizedRoleSlugs = DB::table('user_role')
                    ->join('roles', 'roles.id', '=', 'user_role.role_id')
                    ->where('user_role.user_id', $this->getKey())
                    ->pluck('roles.slug')
                    ->map(static fn ($slug): string => (string) $slug)
                    ->all();
            }
        }

        foreach ($targets as $target) {
            if (in_array($target, $this->memoizedRoleSlugs, true)) {
                return true;
            }
        }

        return false;
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $primarySlug = $this->role instanceof UserRole ? $this->role->value : (string) $this->role;

        if ($primarySlug === UserRole::SuperAdmin->value) {
            return true;
        }

        if ($permissionSlug !== 'clinics.manage' && $primarySlug === UserRole::Admin->value) {
            return true;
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

        $permissionMap = $this->resolvePermissionMap($primarySlug);

        return isset($permissionMap[$permissionSlug]);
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
        $this->clearPermissionCache();

        if (SchemaMemo::hasTable('roles') && SchemaMemo::hasTable('user_role')) {
            $roleModel = Role::query()->where('slug', $role->value)->first();
            if ($roleModel) {
                $this->roles()->sync([$roleModel->id]);
            }
        }
    }

    public function clearPermissionCache(): void
    {
        $this->memoizedRoleSlugs = null;
        $this->memoizedPermissionMap = null;
    }

    /**
     * Resolve and memoize all permission slugs for this user in at most 1 database query per request.
     *
     * @return array<string, bool>
     */
    private function resolvePermissionMap(string $primarySlug): array
    {
        if ($this->memoizedPermissionMap !== null) {
            return $this->memoizedPermissionMap;
        }

        if ($this->relationLoaded('roles') && $this->roles->isNotEmpty() && $this->roles->every(fn (Role $r): bool => $r->relationLoaded('permissions'))) {
            $slugs = [];
            foreach ($this->roles as $role) {
                foreach ($role->permissions as $permission) {
                    $slugs[$permission->slug] = true;
                }
            }

            return $this->memoizedPermissionMap = $slugs;
        }

        if (
            SchemaMemo::hasTable('roles')
            && SchemaMemo::hasTable('permissions')
            && SchemaMemo::hasTable('role_permission')
            && SchemaMemo::hasTable('user_role')
        ) {
            $pivotRoleIds = DB::table('user_role')
                ->where('user_id', $this->getKey())
                ->pluck('role_id')
                ->all();

            if ($pivotRoleIds !== []) {
                $slugs = DB::table('role_permission')
                    ->join('permissions', 'permissions.id', '=', 'role_permission.permission_id')
                    ->whereIn('role_permission.role_id', $pivotRoleIds)
                    ->pluck('permissions.slug')
                    ->all();

                return $this->memoizedPermissionMap = array_fill_keys($slugs, true);
            }

            $roleId = DB::table('roles')->where('slug', $primarySlug)->value('id');
            if ($roleId !== null) {
                $slugs = DB::table('role_permission')
                    ->join('permissions', 'permissions.id', '=', 'role_permission.permission_id')
                    ->where('role_permission.role_id', (int) $roleId)
                    ->pluck('permissions.slug')
                    ->all();

                return $this->memoizedPermissionMap = array_fill_keys($slugs, true);
            }
        }

        return $this->memoizedPermissionMap = array_fill_keys(
            RbacService::defaultPermissionsForRole($primarySlug),
            true
        );
    }
}
