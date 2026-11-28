<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\VisitQueueStatus;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\PatientVisit;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicQueueAndHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_and_clinic_admin_can_login_with_phone_number(): void
    {
        $this->seed();

        // Patient logs in with 10-digit mobile number
        $this->post(route('login.post'), [
            'login' => '9820020002',
            'password' => 'Patient@1234',
        ])->assertRedirect(route('patient.dashboard'));

        $this->assertAuthenticated();
        $this->post(route('logout'));

        // Clinic Admin / Doctor logs in with formatted phone number
        $this->post(route('login.post'), [
            'login' => '+91 98100 10001',
            'password' => 'Admin@1234',
        ])->assertRedirect(route('admin.queue.index'));

        $this->assertAuthenticated();
    }

    public function test_walk_in_token_ordered_tablet_prescription_and_clinic_billing_workflow(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@medicareclinic.com')->firstOrFail();
        $patient = User::query()->where('email', 'patient@medicareclinic.com')->firstOrFail();
        $otherPatient = User::query()->where('email', 'priya@medicareclinic.com')->firstOrFail();
        $doctor = Doctor::query()->firstOrFail();
        $service = Service::query()->firstOrFail();

        $this->actingAs($admin)->get(route('admin.queue.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.visits.index'))->assertOk();

        // Issue Walk-in Token for existing patient by phone
        $this->actingAs($admin)->post(route('admin.queue.walkin'), [
            'patient_name' => $patient->name,
            'patient_phone' => '9820020002',
            'patient_age' => 34,
            'patient_gender' => 'Male',
            'doctor_id' => $doctor->id,
            'service_id' => $service->id,
            'chief_complaint' => 'High fever and cough since last night.',
            'open_immediately' => 1,
        ])->assertRedirect();

        $visit = PatientVisit::query()->latest('id')->firstOrFail();
        $this->assertSame($patient->id, $visit->user_id);
        $this->assertGreaterThanOrEqual(1, $visit->token_number);

        $this->actingAs($admin)->get(route('admin.visits.show', $visit))->assertOk();

        // Save Vitals, Diagnosis, Ordered Tablets (#1, #2, #3), and Clinic Bill
        $this->actingAs($admin)->put(route('admin.visits.update', $visit), [
            'doctor_id' => $doctor->id,
            'service_id' => $service->id,
            'queue_status' => VisitQueueStatus::Completed->value,
            'blood_pressure' => '120/80 mmHg',
            'temperature' => '101.2',
            'pulse_rate' => '88 bpm',
            'spo2' => '98%',
            'weight_kg' => '72.0',
            'chief_complaint' => 'High fever and cough.',
            'diagnosis' => 'Viral Fever',
            'doctor_notes' => 'Take rest and drink warm water.',
            'follow_up_date' => now()->addDays(4)->toDateString(),
            'consultation_fee' => 300,
            'treatment_fee' => 100,
            'medicine_fee' => 150,
            'payment_mode' => 'upi',
            'payment_status' => 'paid',
            'prescriptions' => [
                [
                    'medicine_name' => 'Dolo 650mg',
                    'medicine_type' => 'Tablet',
                    'dosage' => '1-1-1',
                    'timing' => 'After Food',
                    'duration' => '3 Days',
                    'quantity' => 9,
                    'instructions' => 'For fever',
                ],
                [
                    'medicine_name' => 'Pantoprazole 40mg',
                    'medicine_type' => 'Tablet',
                    'dosage' => '1-0-0',
                    'timing' => 'Before Food',
                    'duration' => '5 Days',
                    'quantity' => 5,
                    'instructions' => 'Morning empty stomach',
                ],
                [
                    'medicine_name' => 'Cetirizine 10mg',
                    'medicine_type' => 'Tablet',
                    'dosage' => '0-0-1',
                    'timing' => 'After Food',
                    'duration' => '5 Days',
                    'quantity' => 5,
                    'instructions' => 'Bedtime',
                ],
            ],
        ])->assertRedirect(route('admin.visits.show', $visit));

        $visit->refresh()->load('prescriptions');
        $this->assertSame(VisitQueueStatus::Completed, $visit->queue_status);
        $this->assertSame('550.00', (string) $visit->total_bill);
        $this->assertSame(3, $visit->prescriptions->count());
        $this->assertSame(['Dolo 650mg', 'Pantoprazole 40mg', 'Cetirizine 10mg'], $visit->prescriptions->pluck('medicine_name')->all());
        $this->assertSame([1, 2, 3], $visit->prescriptions->pluck('sort_order')->all());
        $this->assertStringContainsString('wa.me/919820020002', $visit->whatsappShareUrl());

        // Print slip works for Admin & owning Patient, forbidden for other Patient
        $this->actingAs($admin)->get(route('admin.visits.print', $visit))
            ->assertOk()
            ->assertSee('Dolo 650mg')
            ->assertSee('550.00');

        $this->actingAs($patient)->get(route('patient.history'))
            ->assertOk()
            ->assertSee('Viral Fever')
            ->assertSee('Dolo 650mg');

        $this->actingAs($patient)->get(route('patient.history.print', $visit))->assertOk();
        $this->actingAs($otherPatient)->get(route('patient.history.print', $visit))->assertForbidden();
    }

    public function test_appointment_with_treatment_can_be_checked_into_queue_and_completed(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@medicareclinic.com')->firstOrFail();
        $patient = User::query()->where('email', 'patient@medicareclinic.com')->firstOrFail();
        $doctor = Doctor::query()->where('specialization', 'Cardiology')->firstOrFail();
        $service = Service::query()->where('department', 'Cardiology')->firstOrFail();
        $nextMonday = Carbon::now()->next(Carbon::MONDAY)->toDateString();

        $this->actingAs($patient)->post(route('appointments.store'), [
            'doctor_id' => $doctor->id,
            'service_id' => $service->id,
            'specialization' => $doctor->specialization,
            'appointment_date' => $nextMonday,
            'appointment_time' => '10:30:00',
            'patient_name' => $patient->name,
            'patient_email' => $patient->email,
            'patient_phone' => '+91 98200 20002',
            'symptoms' => 'BP review and tablet refill.',
        ])->assertRedirect();

        $appointment = Appointment::query()->latest('id')->firstOrFail();
        $this->assertSame($service->id, $appointment->service_id);

        // Admin checks appointment into queue
        $this->actingAs($admin)->post(route('admin.queue.checkin', $appointment))->assertRedirect();
        $visit = PatientVisit::query()->where('appointment_id', $appointment->id)->firstOrFail();

        // Completing visit auto-completes linked appointment
        $this->actingAs($admin)->put(route('admin.visits.update', $visit), [
            'doctor_id' => $doctor->id,
            'service_id' => $service->id,
            'queue_status' => VisitQueueStatus::Completed->value,
            'diagnosis' => 'Stable BP',
            'consultation_fee' => 500,
            'treatment_fee' => 0,
            'medicine_fee' => 0,
            'payment_mode' => 'cash',
            'payment_status' => 'paid',
        ])->assertRedirect();

        $this->assertSame(AppointmentStatus::Completed, $appointment->fresh()->status);
    }
}
