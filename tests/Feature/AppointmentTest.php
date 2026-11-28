<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_can_book_appointment_and_double_booking_is_prevented(): void
    {
        $this->seed();

        $patientOne = User::query()->where('email', 'patient@medicareclinic.com')->firstOrFail();
        $patientTwo = User::query()->where('email', 'priya@medicareclinic.com')->firstOrFail();
        $doctor = Doctor::query()->where('specialization', 'Cardiology')->firstOrFail();

        // Pick a future Monday beyond seeded sample appointments so schedule is guaranteed active and free
        $nextMonday = Carbon::now()->next(Carbon::MONDAY)->addWeek()->toDateString();

        $this->getJson(route('appointments.slots', ['doctor_id' => $doctor->id, 'date' => $nextMonday]))
            ->assertOk()
            ->assertJsonStructure(['doctor', 'specialization', 'slots']);

        $firstBooking = $this->actingAs($patientOne)->post(route('appointments.store'), [
            'doctor_id' => $doctor->id,
            'specialization' => $doctor->specialization,
            'appointment_date' => $nextMonday,
            'appointment_time' => '10:00:00',
            'patient_name' => $patientOne->name,
            'patient_email' => $patientOne->email,
            'patient_phone' => '+91 98200 20002',
            'patient_age' => 34,
            'patient_gender' => 'Male',
            'symptoms' => 'Mild chest tightness after exercise.',
        ]);

        $appointment = Appointment::query()->latest('id')->firstOrFail();
        $firstBooking->assertRedirect(route('appointments.confirmation', $appointment->appointment_number));
        $this->assertSame(AppointmentStatus::Pending, $appointment->status);

        // Attempt to double book the exact same doctor, date, and slot
        $secondBooking = $this->actingAs($patientTwo)->post(route('appointments.store'), [
            'doctor_id' => $doctor->id,
            'specialization' => $doctor->specialization,
            'appointment_date' => $nextMonday,
            'appointment_time' => '10:00:00',
            'patient_name' => $patientTwo->name,
            'patient_email' => $patientTwo->email,
            'patient_phone' => '+91 98300 30003',
            'symptoms' => 'Routine blood pressure check.',
        ]);

        $secondBooking->assertSessionHasErrors('appointment_time');
        $this->assertSame(
            1,
            Appointment::query()
                ->where('doctor_id', $doctor->id)
                ->whereDate('appointment_date', $nextMonday)
                ->where('appointment_time', '10:00:00')
                ->count()
        );

        // Cancelling the first appointment frees the slot for rebooking
        $this->actingAs($patientOne)
            ->patch(route('patient.appointments.cancel', $appointment))
            ->assertRedirect();

        $this->assertSame(AppointmentStatus::Cancelled, $appointment->fresh()->status);

        $rebooking = $this->actingAs($patientTwo)->post(route('appointments.store'), [
            'doctor_id' => $doctor->id,
            'specialization' => $doctor->specialization,
            'appointment_date' => $nextMonday,
            'appointment_time' => '10:00:00',
            'patient_name' => $patientTwo->name,
            'patient_email' => $patientTwo->email,
            'patient_phone' => '+91 98300 30003',
            'symptoms' => 'Routine blood pressure check.',
        ]);

        $rebooking->assertRedirect();
        $this->assertSame(
            1,
            Appointment::query()
                ->where('doctor_id', $doctor->id)
                ->whereDate('appointment_date', $nextMonday)
                ->where('appointment_time', '10:00:00')
                ->where('status', '!=', AppointmentStatus::Cancelled->value)
                ->count()
        );
    }
}
