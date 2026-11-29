<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Role;
use App\Models\User;
use App\Services\RbacService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InitialAdminUserMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_initial_admin_user_migration_creates_admin_with_secure_hash_and_permissions(): void
    {
        $admin = User::query()->where('email', 'admin@medicare.com')->first();

        $this->assertNotNull($admin);
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->is_active);
        $this->assertNotNull($admin->email_verified_at);
        $this->assertNotSame('Medicare@12345', $admin->getAuthPassword());
        $this->assertTrue(Hash::check('Medicare@12345', $admin->getAuthPassword()));

        $adminRole = Role::query()->where('slug', UserRole::Admin->value)->first();
        $this->assertNotNull($adminRole);
        $this->assertTrue($admin->roles()->where('roles.id', $adminRole->id)->exists());

        $expectedPermissions = RbacService::defaultPermissionsForRole(UserRole::Admin->value);
        $this->assertCount(count($expectedPermissions), $adminRole->permissions);
        $this->assertTrue($admin->hasPermission('users.manage'));
        $this->assertTrue($admin->hasPermission('roles.manage'));
        $this->assertTrue($admin->hasPermission('settings.manage'));
        $this->assertFalse($admin->hasPermission('clinics.manage'));
    }

    public function test_initial_admin_user_can_authenticate_and_access_admin_console(): void
    {
        $response = $this->post(route('login.post'), [
            'login' => 'admin@medicare.com',
            'password' => 'Medicare@12345',
        ]);

        $response->assertRedirect(route('admin.queue.index'));
        $this->assertAuthenticated();

        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.users.index'))->assertOk();
        $this->get(route('admin.roles.index'))->assertOk();
    }

    public function test_initial_admin_user_migration_is_idempotent_and_preserves_existing_users(): void
    {
        $existingAdmin = User::query()->where('email', 'admin@medicare.com')->firstOrFail();
        $existingAdmin->update([
            'name' => 'Custom Admin Name',
            'password' => Hash::make('CustomPass@999'),
        ]);
        $originalPasswordHash = $existingAdmin->fresh()->getAuthPassword();

        $otherUser = User::factory()->create([
            'name' => 'Existing Patient',
            'email' => 'existing.patient@example.com',
            'role' => UserRole::Patient,
        ]);

        $migration = require database_path('migrations/2026_11_29_000001_create_initial_admin_user.php');
        $migration->up();

        $this->assertSame(1, User::query()->where('email', 'admin@medicare.com')->count());
        $refreshedAdmin = $existingAdmin->fresh();
        $this->assertSame('Custom Admin Name', $refreshedAdmin->name);
        $this->assertSame($originalPasswordHash, $refreshedAdmin->getAuthPassword());
        $this->assertTrue(Hash::check('CustomPass@999', $refreshedAdmin->getAuthPassword()));

        $this->assertDatabaseHas('users', [
            'id' => $otherUser->id,
            'email' => 'existing.patient@example.com',
            'name' => 'Existing Patient',
        ]);

        $migration->down();
        $this->assertDatabaseHas('users', ['email' => 'admin@medicare.com']);
        $this->assertDatabaseHas('users', ['email' => 'existing.patient@example.com']);
    }
}
