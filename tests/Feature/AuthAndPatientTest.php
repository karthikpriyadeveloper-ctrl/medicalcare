<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Address;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndPatientTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_can_register_and_login(): void
    {
        $registerResponse = $this->post(route('register.post'), [
            'name' => 'Kiran Verma',
            'email' => 'kiran@example.com',
            'phone' => '+91 98765 43210',
            'gender' => 'Male',
            'password' => 'SecretPass123',
            'password_confirmation' => 'SecretPass123',
        ]);

        $registerResponse->assertRedirect(route('patient.dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'kiran@example.com',
            'role' => UserRole::Patient->value,
        ]);

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();

        $loginResponse = $this->post(route('login.post'), [
            'email' => 'kiran@example.com',
            'password' => 'SecretPass123',
        ]);

        $loginResponse->assertRedirect(route('patient.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_patient_can_manage_profile_password_and_addresses(): void
    {
        $patient = User::factory()->create([
            'password' => Hash::make('OldPass123'),
        ]);

        $this->actingAs($patient)
            ->put(route('patient.profile.update'), [
                'name' => 'Updated Patient',
                'phone' => '+91 99999 88888',
                'gender' => 'Female',
                'blood_group' => 'B+',
            ])
            ->assertRedirect();

        $this->assertSame('Updated Patient', $patient->fresh()->name);

        $this->actingAs($patient)
            ->put(route('patient.profile.password'), [
                'current_password' => 'OldPass123',
                'password' => 'NewPass1234',
                'password_confirmation' => 'NewPass1234',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('NewPass1234', $patient->fresh()->password));

        $this->actingAs($patient)
            ->post(route('patient.addresses.store'), [
                'label' => 'Work',
                'full_name' => 'Updated Patient',
                'phone' => '+91 99999 88888',
                'address_line_1' => '10 Tech Park',
                'city' => 'Bengaluru',
                'state' => 'Karnataka',
                'postal_code' => '560103',
                'country' => 'India',
                'is_default' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('addresses', [
            'user_id' => $patient->id,
            'label' => 'Work',
            'is_default' => true,
        ]);
    }

    public function test_patient_cannot_access_other_patients_orders_addresses_or_admin_routes(): void
    {
        $this->seed();

        $patientOne = User::query()->where('email', 'patient@medicareclinic.com')->firstOrFail();
        $patientTwo = User::query()->where('email', 'priya@medicareclinic.com')->firstOrFail();

        $orderOne = Order::query()->where('user_id', $patientOne->id)->firstOrFail();
        $addressOne = Address::query()->where('user_id', $patientOne->id)->firstOrFail();

        $this->actingAs($patientTwo)
            ->get(route('patient.orders.show', $orderOne))
            ->assertForbidden();

        $this->actingAs($patientTwo)
            ->delete(route('patient.addresses.destroy', $addressOne))
            ->assertForbidden();

        $this->actingAs($patientTwo)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_all_patient_dashboard_and_password_reset_views_render(): void
    {
        $this->seed();
        $patient = User::query()->where('email', 'patient@medicareclinic.com')->firstOrFail();

        $this->get(route('login'))->assertOk();
        $this->get(route('register'))->assertOk();
        $this->get(route('password.request'))->assertOk();

        $this->actingAs($patient)->get(route('patient.dashboard'))->assertOk();
        $this->actingAs($patient)->get(route('patient.appointments'))->assertOk();
        $this->actingAs($patient)->get(route('patient.orders'))->assertOk();
        $this->actingAs($patient)->get(route('patient.profile'))->assertOk();
        $this->actingAs($patient)->get(route('patient.addresses.index'))->assertOk();
    }
}
