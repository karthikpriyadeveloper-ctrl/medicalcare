<?php

use App\Enums\UserRole;
use App\Services\RbacService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ADMIN_EMAIL = 'admin@medicare.com';

    private const ADMIN_NAME = 'Clinic Administrator';

    private const ADMIN_PASSWORD = 'Medicare@12345';

    /**
     * Create the initial Clinic Admin user and ensure its admin role and permissions exist.
     */
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $hasRoleColumn = Schema::hasColumn('users', 'role');
        $hasIsActiveColumn = Schema::hasColumn('users', 'is_active');
        $hasRolesTable = Schema::hasTable('roles');
        $hasPermissionsTable = Schema::hasTable('permissions');
        $hasRolePermissionTable = Schema::hasTable('role_permission');
        $hasUserRoleTable = Schema::hasTable('user_role');

        DB::transaction(function () use (
            $hasRoleColumn,
            $hasIsActiveColumn,
            $hasRolesTable,
            $hasPermissionsTable,
            $hasRolePermissionTable,
            $hasUserRoleTable
        ): void {
            $now = now();

            $adminRoleId = $this->ensureAdminRoleAndPermissions(
                $now,
                $hasRolesTable,
                $hasPermissionsTable,
                $hasRolePermissionTable
            );

            $userAlreadyExists = DB::table('users')
                ->where('email', self::ADMIN_EMAIL)
                ->exists();

            if ($userAlreadyExists) {
                return;
            }

            $userData = [
                'name' => self::ADMIN_NAME,
                'email' => self::ADMIN_EMAIL,
                'email_verified_at' => $now,
                'password' => Hash::make(self::ADMIN_PASSWORD),
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if ($hasRoleColumn) {
                $userData['role'] = UserRole::Admin->value;
            }

            if ($hasIsActiveColumn) {
                $userData['is_active'] = true;
            }

            DB::table('users')->insertOrIgnore($userData);

            $adminUserId = DB::table('users')
                ->where('email', self::ADMIN_EMAIL)
                ->value('id');

            if ($adminUserId !== null && $adminRoleId !== null && $hasUserRoleTable) {
                DB::table('user_role')->insertOrIgnore([
                    'user_id' => (int) $adminUserId,
                    'role_id' => $adminRoleId,
                ]);
            }
        });
    }

    /**
     * Intentionally a no-op so rolling back never deletes or modifies live user records.
     */
    public function down(): void {}

    /**
     * Ensure the system Clinic Admin role and its default permissions exist without overwriting existing rows.
     */
    private function ensureAdminRoleAndPermissions(
        Carbon $now,
        bool $hasRolesTable,
        bool $hasPermissionsTable,
        bool $hasRolePermissionTable
    ): ?int {
        if (! $hasRolesTable) {
            return null;
        }

        $roleSlug = UserRole::Admin->value;

        DB::table('roles')->insertOrIgnore([
            'name' => UserRole::Admin->label(),
            'slug' => $roleSlug,
            'description' => 'Full operational administrator for a single clinic instance.',
            'is_system' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $adminRoleId = DB::table('roles')
            ->where('slug', $roleSlug)
            ->value('id');

        if ($adminRoleId === null) {
            return null;
        }

        $adminRoleId = (int) $adminRoleId;

        if (! $hasPermissionsTable || ! $hasRolePermissionTable) {
            return $adminRoleId;
        }

        $adminPermissionSlugs = RbacService::defaultPermissionsForRole($roleSlug);
        $definitionsBySlug = [];

        foreach (RbacService::permissionDefinitions() as $definition) {
            $definitionsBySlug[$definition['slug']] = $definition;
        }

        $existingPermissionSlugs = DB::table('permissions')
            ->whereIn('slug', $adminPermissionSlugs)
            ->pluck('slug')
            ->all();

        $existingLookup = array_flip($existingPermissionSlugs);
        $missingPermissions = [];

        foreach ($adminPermissionSlugs as $slug) {
            if (isset($existingLookup[$slug]) || ! isset($definitionsBySlug[$slug])) {
                continue;
            }

            $definition = $definitionsBySlug[$slug];
            $missingPermissions[] = [
                'name' => $definition['name'],
                'slug' => $definition['slug'],
                'module' => $definition['module'],
                'description' => $definition['description'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($missingPermissions !== []) {
            DB::table('permissions')->insertOrIgnore($missingPermissions);
        }

        $permissionIds = DB::table('permissions')
            ->whereIn('slug', $adminPermissionSlugs)
            ->pluck('id')
            ->all();

        if ($permissionIds !== []) {
            $pivotRows = array_map(
                static fn (int|string $permissionId): array => [
                    'role_id' => $adminRoleId,
                    'permission_id' => (int) $permissionId,
                ],
                $permissionIds
            );

            DB::table('role_permission')->insertOrIgnore($pivotRows);
        }

        return $adminRoleId;
    }
};
