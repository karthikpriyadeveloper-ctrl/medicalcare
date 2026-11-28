<?php

namespace Tests\Feature;

use App\Enums\VisitQueueStatus;
use App\Models\Doctor;
use App\Models\PatientVisit;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NurseDoctorPatientWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_nurse_to_doctor_to_nurse_notification_billing_and_whatsapp_flow(): void
    {
        $this->seed();

        $nurse = User::query()->where('email', 'nurse@medicareclinic.com')->firstOrFail();
        $doctorUser = User::query()->where('email', 'doctor@medicareclinic.com')->firstOrFail();
        $patient = User::query()->where('email', 'patient@medicareclinic.com')->firstOrFail();
        $doctor = Doctor::query()->where('user_id', $doctorUser->id)->firstOrFail();
        $service = Service::query()->firstOrFail();

        // 1. Nurse logs in via Phone Number -> lands on Nurse Clinic Desk
        $this->post(route('login.post'), [
            'login' => '9810010002',
            'password' => 'Nurse@1234',
        ])->assertRedirect(route('nurse.dashboard'));

        $this->actingAs($nurse)->get(route('nurse.dashboard'))->assertOk();
        $this->actingAs($nurse)->get(route('nurse.staff'))->assertOk()->assertSee('Sister Kavitha R.');

        // Nurse registers walk-in patient, records Weight & BP, and sends to Doctor
        $this->actingAs($nurse)->post(route('nurse.walkin'), [
            'patient_name' => $patient->name,
            'patient_phone' => '9820020002',
            'patient_age' => 34,
            'patient_gender' => 'Male',
            'doctor_id' => $doctor->id,
            'service_id' => $service->id,
            'weight_kg' => '68.5',
            'blood_pressure' => '130/84',
            'temperature' => '100.8',
            'spo2' => '98%',
            'chief_complaint' => 'Severe fever and body pain.',
        ])->assertRedirect();

        $visit = PatientVisit::query()->latest('id')->firstOrFail();
        $this->assertSame(VisitQueueStatus::SentToDoctor, $visit->queue_status);
        $this->assertSame('68.50', (string) $visit->weight_kg);
        $this->assertSame('130/84', $visit->blood_pressure);
        $this->assertNotNull($visit->nurse_id);

        // 2. Doctor logs in via Phone Number -> lands on Doctor Panel & sees patient
        $this->post(route('logout'));
        $this->post(route('login.post'), [
            'login' => '9810010003',
            'password' => 'Doctor@1234',
        ])->assertRedirect(route('doctor.dashboard'));

        $this->actingAs($doctorUser)->get(route('doctor.dashboard'))
            ->assertOk()
            ->assertSee($patient->name)
            ->assertSee('130/84');

        $this->actingAs($doctorUser)->getJson(route('doctor.queue.poll'))
            ->assertOk()
            ->assertJsonPath('count', fn (int $c): bool => $c >= 1);

        // Doctor opens consult, prescribes 1 Injection (150) + 2 Ordered Tablets (36 + 50 = 86), sends to Nurse
        $this->actingAs($doctorUser)->get(route('doctor.consult', $visit))->assertOk();
        $this->assertSame(VisitQueueStatus::InConsultation, $visit->fresh()->queue_status);

        $this->actingAs($doctorUser)->put(route('doctor.consult.save', $visit), [
            'service_id' => $service->id,
            'diagnosis' => 'High Viral Fever',
            'doctor_notes' => 'Take rest for 3 days.',
            'nurse_instructions' => 'Give Paracetamol IM injection first, then hand over tablets.',
            'consultation_fee' => 300,
            'prescriptions' => [
                [
                    'medicine_name' => 'Paracetamol 1g Injection',
                    'medicine_type' => 'Injection',
                    'dosage' => '1 Dose',
                    'timing' => 'At Clinic',
                    'duration' => 'Stat',
                    'quantity' => 1,
                    'unit_price' => 150,
                    'instructions' => 'IM Injection',
                ],
                [
                    'medicine_name' => 'Dolo 650mg',
                    'medicine_type' => 'Tablet',
                    'dosage' => '1-1-1',
                    'timing' => 'After Food',
                    'duration' => '3 Days',
                    'quantity' => 9,
                    'unit_price' => 4,
                    'instructions' => 'For fever',
                ],
                [
                    'medicine_name' => 'Pantoprazole 40mg',
                    'medicine_type' => 'Tablet',
                    'dosage' => '1-0-0',
                    'timing' => 'Before Food',
                    'duration' => '5 Days',
                    'quantity' => 5,
                    'unit_price' => 10,
                    'instructions' => 'Empty stomach',
                ],
            ],
        ])->assertRedirect(route('doctor.dashboard'));

        $visit->refresh()->load('prescriptions');
        $this->assertSame(VisitQueueStatus::NurseAction, $visit->queue_status);
        $this->assertNotNull($visit->nurse_notified_at);
        $this->assertSame('150.00', (string) $visit->injection_fee);
        $this->assertSame('86.00', (string) $visit->medicine_fee);
        $this->assertSame('536.00', (string) $visit->total_bill);

        // 3. Nurse receives live notification via poll endpoint
        $this->actingAs($nurse)->getJson(route('nurse.notifications.poll'))
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('orders.0.injections', 1)
            ->assertJsonPath('orders.0.tablets', 2);

        // 4. Nurse opens order, gives injection & tablets, finalizes bill & WhatsApps patient
        $this->actingAs($nurse)->get(route('nurse.orders.show', $visit))
            ->assertOk()
            ->assertSee('Paracetamol 1g Injection')
            ->assertSee('Dolo 650mg');

        $this->actingAs($nurse)->put(route('nurse.orders.complete', $visit), [
            'consultation_fee' => 300,
            'injection_fee' => 150,
            'medicine_fee' => 86,
            'treatment_fee' => 0,
            'payment_mode' => 'upi',
            'payment_status' => 'paid',
            'given_ids' => $visit->prescriptions->pluck('id')->all(),
        ])->assertRedirect(route('nurse.orders.show', $visit));

        $visit->refresh();
        $this->assertSame(VisitQueueStatus::Completed, $visit->queue_status);
        $this->assertSame('536.00', (string) $visit->total_bill);
        $this->assertNotNull($visit->nurse_completed_at);

        $this->actingAs($nurse)->get(route('nurse.orders.print', $visit))
            ->assertOk()
            ->assertSee('536.00')
            ->assertSee('Paracetamol 1g Injection');

        $whatsappRedirect = $this->actingAs($nurse)->get(route('nurse.orders.whatsapp', $visit));
        $whatsappRedirect->assertRedirect();
        $this->assertStringContainsString('wa.me/919820020002', (string) $whatsappRedirect->headers->get('Location'));
        $this->assertNotNull($visit->fresh()->bill_sent_whatsapp_at);

        // 5. Patient views their complete history, bill breakdown & staff directory
        $this->actingAs($patient)->get(route('patient.history'))
            ->assertOk()
            ->assertSee('High Viral Fever')
            ->assertSee('536.00');
        $this->actingAs($patient)->get(route('patient.staff'))
            ->assertOk()
            ->assertSee('Sister Kavitha R.')
            ->assertSee('Dr. Arjun Patel');
    }

    public function test_role_access_isolation_between_patient_nurse_and_doctor_panels(): void
    {
        $this->seed();

        $nurse = User::query()->where('email', 'nurse@medicareclinic.com')->firstOrFail();
        $doctor = User::query()->where('email', 'doctor@medicareclinic.com')->firstOrFail();
        $patient = User::query()->where('email', 'patient@medicareclinic.com')->firstOrFail();
        $admin = User::query()->where('email', 'admin@medicareclinic.com')->firstOrFail();

        $this->actingAs($patient)->get(route('nurse.dashboard'))->assertForbidden();
        $this->actingAs($patient)->get(route('doctor.dashboard'))->assertForbidden();
        $this->actingAs($nurse)->get(route('doctor.dashboard'))->assertForbidden();
        $this->actingAs($doctor)->get(route('nurse.dashboard'))->assertForbidden();

        // Admin can oversee Nurse Desk, Doctor Desk, and Nurse Management CRUD
        $this->actingAs($admin)->get(route('nurse.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('doctor.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.nurses.index'))->assertOk();
    }
}
