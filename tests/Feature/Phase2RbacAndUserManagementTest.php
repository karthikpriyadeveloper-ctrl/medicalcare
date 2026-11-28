<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Role;
use App\Models\User;
use App\Services\RbacService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class Phase2RbacAndUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_permission_seeder_creates_all_system_roles_and_permissions(): void
    {
        $this->seed();

        foreach (UserRole::cases() as $roleEnum) {
            $this->assertDatabaseHas('roles', ['slug' => $roleEnum->value]);
        }

        $this->assertGreaterThanOrEqual(35, \App\Models\Permission::query()->count());

        $doctor = User::query()->where('email', 'doctor@medicareclinic.com')->firstOrFail();
        $this->assertTrue($doctor->hasPermission('prescriptions.create'));
        $this->assertTrue($doctor->hasPermission('medical_records.manage'));
        $this->assertFalse($doctor->hasPermission('clinics.manage'));
        $this->assertFalse($doctor->hasPermission('users.manage'));

        $pharmacist = User::query()->where('email', 'pharmacist@medicareclinic.com')->firstOrFail();
        $this->assertTrue($pharmacist->hasPermission('pharmacy.manage'));
        $this->assertTrue($pharmacist->hasPermission('prescriptions.dispense'));
        $this->assertFalse($pharmacist->hasPermission('lab.manage'));

        $labTech = User::query()->where('email', 'lab@medicareclinic.com')->firstOrFail();
        $this->assertTrue($labTech->hasPermission('lab.manage'));
        $this->assertFalse($labTech->hasPermission('invoices.manage'));

        $accountant = User::query()->where('email', 'accountant@medicareclinic.com')->firstOrFail();
        $this->assertTrue($accountant->hasPermission('invoices.manage'));
        $this->assertTrue($accountant->hasPermission('payments.refund'));
        $this->assertFalse($accountant->hasPermission('prescriptions.create'));

        $clinicAdmin = User::query()->where('email', 'admin@medicareclinic.com')->firstOrFail();
        $this->assertTrue($clinicAdmin->hasPermission('users.manage'));
        $this->assertFalse($clinicAdmin->hasPermission('clinics.manage'));
    }

    public function test_permission_and_role_middleware_enforce_access_control(): void
    {
        $this->seed();

        Route::middleware(['web', 'auth', 'permission:lab.manage'])->get('/_test-lab-perm', fn () => response('lab-ok'));
        Route::middleware(['web', 'auth', 'role:pharmacist|admin'])->get('/_test-pharm-role', fn () => response('pharm-ok'));

        $labTech = User::query()->where('email', 'lab@medicareclinic.com')->firstOrFail();
        $pharmacist = User::query()->where('email', 'pharmacist@medicareclinic.com')->firstOrFail();
        $patient = User::query()->where('email', 'patient@medicareclinic.com')->firstOrFail();

        $this->actingAs($labTech)->get('/_test-lab-perm')->assertOk()->assertSee('lab-ok');
        $this->actingAs($pharmacist)->get('/_test-lab-perm')->assertForbidden();
        $this->actingAs($patient)->get('/_test-lab-perm')->assertForbidden();

        $this->actingAs($pharmacist)->get('/_test-pharm-role')->assertOk()->assertSee('pharm-ok');
        $this->actingAs($labTech)->get('/_test-pharm-role')->assertForbidden();
    }

    public function test_clinic_admin_can_manage_staff_users_and_role_permissions_but_cannot_create_super_admin(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@medicareclinic.com')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.create'))->assertOk();

        // Create Receptionist user
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Meena Reception',
            'email' => 'meena.desk@medicareclinic.com',
            'phone' => '+91 98100 55555',
            'role' => UserRole::Receptionist->value,
            'gender' => 'Female',
            'is_active' => '1',
            'password' => 'DeskPass@123',
            'password_confirmation' => 'DeskPass@123',
        ])->assertRedirect(route('admin.users.index'));

        $created = User::query()->where('email', 'meena.desk@medicareclinic.com')->firstOrFail();
        $this->assertSame(UserRole::Receptionist, $created->role);
        $this->assertTrue($created->hasPermission('appointments.manage'));

        // Clinic Admin cannot create a Super Admin
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Rogue Super',
            'email' => 'rogue@medicareclinic.com',
            'phone' => '+91 98100 99999',
            'role' => UserRole::SuperAdmin->value,
            'password' => 'RoguePass@123',
            'password_confirmation' => 'RoguePass@123',
        ])->assertSessionHasErrors('role');

        // Clinic Admin can update role permissions for Receptionist
        $receptionRole = Role::query()->where('slug', UserRole::Receptionist->value)->firstOrFail();
        $this->actingAs($admin)->get(route('admin.roles.index'))->assertOk();

        $this->actingAs($admin)->put(route('admin.roles.update', $receptionRole), [
            'permissions' => ['dashboard.view', 'patients.view', 'appointments.view', 'clinics.manage'],
        ])->assertRedirect();

        // clinics.manage is stripped automatically; appointments.manage was removed
        $this->assertTrue($created->fresh()->hasPermission('patients.view'));
        $this->assertFalse($created->fresh()->hasPermission('appointments.manage'));
        $this->assertFalse($created->fresh()->hasPermission('clinics.manage'));

        // Toggle user status
        $this->actingAs($admin)->patch(route('admin.users.toggle', $created))->assertRedirect();
        $this->assertFalse($created->fresh()->is_active);
    }

    public function test_non_admin_staff_cannot_access_user_or_role_management(): void
    {
        $this->seed();

        $receptionist = User::query()->where('email', 'receptionist@medicareclinic.com')->firstOrFail();

        $this->actingAs($receptionist)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($receptionist)->get(route('admin.roles.index'))->assertForbidden();
    }
}
