<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SingleAdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_admin_can_login_access_dashboard_and_logout(): void
    {
        $admin = User::query()->create([
            'name' => 'Clinic Admin',
            'email' => 'boss@medicareclinic.com',
            'password' => Hash::make('SecretPass@123'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->get('/login')->assertOk()->assertSee('Admin Sign In');
        $this->get('/admin/login')->assertRedirect('/login');

        $this->post('/login', [
            'email' => 'boss@medicareclinic.com',
            'password' => 'SecretPass@123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);

        $this->get('/admin/dashboard')->assertOk()->assertSee('Dashboard Overview');

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_non_admin_staff_and_patient_roles_cannot_login(): void
    {
        $blockedRoles = [
            UserRole::Doctor,
            UserRole::Nurse,
            UserRole::Receptionist,
            UserRole::Pharmacist,
            UserRole::Accountant,
            UserRole::LabTechnician,
            UserRole::Patient,
        ];

        foreach ($blockedRoles as $role) {
            $email = $role->value.'@medicareclinic.com';
            User::query()->create([
                'name' => $role->label(),
                'email' => $email,
                'password' => Hash::make('StaffPass@123'),
                'role' => $role,
                'is_active' => true,
            ]);

            $this->post('/login', [
                'email' => $email,
                'password' => 'StaffPass@123',
            ])->assertSessionHasErrors('email');

            $this->assertGuest();
        }
    }

    public function test_inactive_admin_cannot_login_and_guests_are_redirected_from_admin_routes(): void
    {
        User::query()->create([
            'name' => 'Disabled Admin',
            'email' => 'disabled@medicareclinic.com',
            'password' => Hash::make('SecretPass@123'),
            'role' => UserRole::Admin,
            'is_active' => false,
        ]);

        $this->post('/login', [
            'email' => 'disabled@medicareclinic.com',
            'password' => 'SecretPass@123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/admin/doctors')->assertRedirect(route('login'));
        $this->get('/admin/messages')->assertRedirect(route('login'));
    }
}
