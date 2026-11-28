<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\User;
use App\Models\VitalRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase4PatientsVitalsAndMedicalRecordsTest extends TestCase
{
    use RefreshDatabase;

    public function test_receptionist_can_register_patient_and_issue_walkin_token(): void
    {
        $this->seed();

        $receptionist = User::query()->where('email', 'receptionist@medicareclinic.com')->firstOrFail();
        $doctor = Doctor::query()->firstOrFail();

        $this->post(route('login.post'), [
            'login' => $receptionist->email,
            'password' => 'Reception@1234',
        ])->assertRedirect(route('reception.dashboard'));

        $this->actingAs($receptionist)->get(route('reception.dashboard'))->assertOk();

        $this->actingAs($receptionist)->post(route('clinic.patients.store'), [
            'name' => 'Rohan Deshmukh',
            'phone' => '+91 98451 77889',
            'gender' => 'Male',
            'age' => 42,
            'blood_group' => 'B+',
            'allergies' => 'Sulfa drugs',
        ])->assertRedirect();

        $patient = Patient::query()->where('name', 'Rohan Deshmukh')->firstOrFail();
        $this->assertStringStartsWith('PAT-', $patient->patient_code);
        $this->assertSame('9845177889', $patient->normalized_phone);

        // Issue walk-in token from reception desk
        $this->actingAs($receptionist)->post(route('reception.walkin'), [
            'patient_name' => $patient->name,
            'patient_phone' => $patient->phone,
            'patient_age' => 42,
            'patient_gender' => 'Male',
            'doctor_id' => $doctor->id,
            'chief_complaint' => 'Persistent cough for 4 days.',
        ])->assertRedirect(route('reception.dashboard'));

        $this->assertDatabaseHas('patient_visits', [
            'patient_id' => $patient->id,
            'patient_name' => 'Rohan Deshmukh',
        ]);
    }

    public function test_vitals_compute_bmi_and_private_medical_attachments_enforce_phi_security(): void
    {
        Storage::fake('local');
        $this->seed();

        $doctor = User::query()->where('email', 'doctor@medicareclinic.com')->firstOrFail();
        $nurse = User::query()->where('email', 'nurse@medicareclinic.com')->firstOrFail();
        $accountant = User::query()->where('email', 'accountant@medicareclinic.com')->firstOrFail();
        $otherPatientUser = User::query()->where('email', 'priya@medicareclinic.com')->firstOrFail();
        $patient = Patient::query()->where('email', 'patient@medicareclinic.com')->firstOrFail();

        // Nurse records vitals -> BMI auto-calculated
        $this->actingAs($nurse)->post(route('clinic.patients.vitals.store', $patient), [
            'blood_pressure_systolic' => 124,
            'blood_pressure_diastolic' => 80,
            'temperature' => 98.6,
            'pulse_rate' => 74,
            'spo2' => 99,
            'weight_kg' => 70,
            'height_cm' => 175,
        ])->assertRedirect();

        $vital = VitalRecord::query()->where('patient_id', $patient->id)->latest('id')->firstOrFail();
        $this->assertSame('124/80 mmHg', $vital->blood_pressure);
        $this->assertSame('22.86', (string) $vital->bmi);

        // Doctor uploads a confidential medical record with private PDF attachment
        $this->actingAs($doctor)->post(route('clinic.patients.medical-records.store', $patient), [
            'record_type' => 'external_report',
            'title' => 'Private Psychiatric Evaluation',
            'summary' => 'Confidential follow-up consultation notes.',
            'is_confidential' => '1',
            'attachment' => UploadedFile::fake()->create('private-report.pdf', 120, 'application/pdf'),
        ])->assertRedirect();

        $record = MedicalRecord::query()->where('title', 'Private Psychiatric Evaluation')->firstOrFail();
        $this->assertNotNull($record->attachment_path);
        Storage::disk('local')->assertExists($record->attachment_path);

        // Doctor can download private file -> audit log created
        $this->actingAs($doctor)->get(route('clinic.medical-records.attachment', $record))->assertOk();
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'phi_viewed',
            'auditable_id' => $record->id,
        ]);

        // Nurse cannot access confidential doctor record; Accountant and other patient are blocked
        $this->actingAs($nurse)->get(route('clinic.medical-records.attachment', $record))->assertForbidden();
        $this->actingAs($accountant)->get(route('clinic.medical-records.attachment', $record))->assertForbidden();
        $this->actingAs($otherPatientUser)->get(route('clinic.medical-records.attachment', $record))->assertForbidden();
        $this->actingAs($otherPatientUser)->get(route('clinic.patients.show', $patient))->assertForbidden();
    }
}
