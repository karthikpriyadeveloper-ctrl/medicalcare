<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AppointmentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_visitor_can_submit_appointment_request_and_admin_can_manage_it(): void
    {
        $doctor = Doctor::query()->active()->firstOrFail();

        $response = $this->post('/book-appointment', [
            'patient_name' => 'Priya Nair',
            'patient_phone' => '+91 98450 11223',
            'patient_email' => 'priya.nair@example.com',
            'doctor_id' => $doctor->id,
            'appointment_date' => now()->addDays(3)->toDateString(),
            'appointment_time' => '10:30:00',
            'message' => 'Follow-up consultation for blood pressure review.',
        ]);

        $appointment = Appointment::query()->where('patient_email', 'priya.nair@example.com')->first();
        $this->assertNotNull($appointment);
        $this->assertSame(AppointmentStatus::Pending, $appointment->status);

        $response->assertRedirect(route('appointments.confirmation', $appointment->appointment_number));

        $this->get(route('appointments.confirmation', $appointment->appointment_number))
            ->assertOk()
            ->assertSee($appointment->appointment_number)
            ->assertSee('Priya Nair')
            ->assertSee($doctor->name);

        $admin = User::query()->where('role', UserRole::Admin->value)->firstOrFail();
        $this->actingAs($admin);

        $this->get(route('admin.appointments.index'))
            ->assertOk()
            ->assertSee($appointment->appointment_number)
            ->assertSee('Priya Nair');

        $this->patch(route('admin.appointments.status', $appointment), [
            'status' => AppointmentStatus::Confirmed->value,
            'notes' => 'Confirmed for 10:30 AM slot.',
        ])->assertRedirect();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => AppointmentStatus::Confirmed->value,
            'notes' => 'Confirmed for 10:30 AM slot.',
        ]);

        $this->delete(route('admin.appointments.destroy', $appointment))->assertRedirect();
        $this->assertDatabaseMissing('appointments', ['id' => $appointment->id]);
    }
}
