<?php

namespace App\Services;

use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\User;
use App\Models\VitalRecord;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;

class PatientRecordService
{
    public function findOrCreateFromUser(User $user): ?Patient
    {
        if (! Schema::hasTable('patients')) {
            return null;
        }

        $existing = Patient::query()->where('user_id', $user->id)->first();
        if ($existing) {
            return $existing;
        }

        $normalized = User::normalizePhone($user->phone);
        if ($normalized !== '') {
            $byPhone = Patient::query()->where('normalized_phone', $normalized)->first();
            if ($byPhone) {
                if ($byPhone->user_id === null) {
                    $byPhone->update(['user_id' => $user->id]);
                }

                return $byPhone;
            }
        }

        return Patient::query()->create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone ?: 'N/A',
            'date_of_birth' => $user->date_of_birth,
            'age' => $user->date_of_birth?->age,
            'gender' => $user->gender,
            'blood_group' => $user->blood_group,
            'emergency_contact_phone' => $user->emergency_contact,
            'is_active' => $user->is_active,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function findOrCreateForVisit(array $data, ?User $matchedUser = null): ?Patient
    {
        if (! Schema::hasTable('patients')) {
            return null;
        }

        if (! empty($data['patient_id'])) {
            $direct = Patient::query()->find($data['patient_id']);
            if ($direct) {
                return $direct;
            }
        }

        if ($matchedUser) {
            return $this->findOrCreateFromUser($matchedUser);
        }

        $normalized = User::normalizePhone((string) ($data['patient_phone'] ?? ''));
        if ($normalized !== '') {
            $existing = Patient::query()->where('normalized_phone', $normalized)->first();
            if ($existing) {
                return $existing;
            }
        }

        return Patient::query()->create([
            'name' => (string) ($data['patient_name'] ?? 'Walk-in Patient'),
            'email' => $data['patient_email'] ?? null,
            'phone' => (string) ($data['patient_phone'] ?? 'N/A'),
            'age' => isset($data['patient_age']) && $data['patient_age'] !== '' ? (int) $data['patient_age'] : null,
            'gender' => $data['patient_gender'] ?? null,
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordVitals(
        Patient $patient,
        array $data,
        ?PatientVisit $visit = null,
        ?User $recorder = null
    ): VitalRecord {
        $bp = trim((string) ($data['blood_pressure'] ?? '')) ?: null;
        $systolic = isset($data['blood_pressure_systolic']) && $data['blood_pressure_systolic'] !== ''
            ? (int) $data['blood_pressure_systolic']
            : null;
        $diastolic = isset($data['blood_pressure_diastolic']) && $data['blood_pressure_diastolic'] !== ''
            ? (int) $data['blood_pressure_diastolic']
            : null;

        if ($bp && (! $systolic || ! $diastolic) && preg_match('/^(\d{2,3})\s*\/\s*(\d{2,3})/', $bp, $m)) {
            $systolic = (int) $m[1];
            $diastolic = (int) $m[2];
        }

        $tempNumeric = isset($data['temperature']) && $data['temperature'] !== ''
            ? (float) preg_replace('/[^0-9.]/', '', (string) $data['temperature'])
            : null;

        $pulseNumeric = isset($data['pulse_rate']) && $data['pulse_rate'] !== ''
            ? (int) preg_replace('/\D+/', '', (string) $data['pulse_rate'])
            : null;

        $spo2Numeric = isset($data['spo2']) && $data['spo2'] !== ''
            ? (int) preg_replace('/\D+/', '', (string) $data['spo2'])
            : null;

        $vital = VitalRecord::query()->create([
            'patient_id' => $patient->id,
            'patient_visit_id' => $visit?->id,
            'recorded_by' => $recorder?->id,
            'blood_pressure_systolic' => $systolic ?: null,
            'blood_pressure_diastolic' => $diastolic ?: null,
            'blood_pressure' => $bp,
            'temperature' => $tempNumeric ?: null,
            'pulse_rate' => $pulseNumeric ?: null,
            'respiratory_rate' => isset($data['respiratory_rate']) && $data['respiratory_rate'] !== '' ? (int) $data['respiratory_rate'] : null,
            'spo2' => $spo2Numeric ?: null,
            'weight_kg' => isset($data['weight_kg']) && $data['weight_kg'] !== '' ? (float) $data['weight_kg'] : null,
            'height_cm' => isset($data['height_cm']) && $data['height_cm'] !== '' ? (float) $data['height_cm'] : null,
            'blood_glucose' => isset($data['blood_glucose']) && $data['blood_glucose'] !== '' ? (float) $data['blood_glucose'] : null,
            'notes' => $data['notes'] ?? null,
            'recorded_at' => now(),
        ]);

        if ($visit) {
            $visit->update([
                'blood_pressure' => $vital->blood_pressure ?? $visit->blood_pressure,
                'temperature' => $vital->temperature !== null ? (string) $vital->temperature : $visit->temperature,
                'pulse_rate' => $vital->pulse_rate !== null ? $vital->pulse_rate.' bpm' : $visit->pulse_rate,
                'weight_kg' => $vital->weight_kg ?? $visit->weight_kg,
                'spo2' => $vital->spo2 !== null ? $vital->spo2.'%' : $visit->spo2,
            ]);
        }

        return $vital;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addMedicalRecord(
        Patient $patient,
        array $data,
        ?UploadedFile $attachment = null,
        ?User $creator = null
    ): MedicalRecord {
        $attachmentPath = null;
        $originalName = null;

        if ($attachment) {
            $attachmentPath = $attachment->store('medical-records/'.$patient->id, 'local');
            $originalName = $attachment->getClientOriginalName();
        }

        return MedicalRecord::query()->create([
            'patient_id' => $patient->id,
            'patient_visit_id' => $data['patient_visit_id'] ?? null,
            'doctor_id' => $data['doctor_id'] ?? $creator?->doctorProfile?->id,
            'created_by' => $creator?->id,
            'record_type' => $data['record_type'] ?? 'consultation',
            'title' => $data['title'],
            'summary' => $data['summary'],
            'diagnosis_code' => $data['diagnosis_code'] ?? null,
            'treatment_plan' => $data['treatment_plan'] ?? null,
            'attachment_path' => $attachmentPath,
            'attachment_original_name' => $originalName,
            'is_confidential' => (bool) ($data['is_confidential'] ?? false),
            'recorded_at' => ! empty($data['recorded_at']) ? $data['recorded_at'] : now(),
        ]);
    }
}
