<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\VisitQueueStatus;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Nurse;
use App\Models\PatientVisit;
use App\Models\Service;
use App\Models\User;
use App\Models\VisitPrescription;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ClinicVisitService
{
    public function normalizePhone(?string $phone): string
    {
        return User::normalizePhone($phone);
    }

    public function findUserByPhone(?string $phone): ?User
    {
        $target = $this->normalizePhone($phone);
        if ($target === '') {
            return null;
        }

        if (Schema::hasColumn('users', 'normalized_phone')) {
            $indexedMatch = User::query()
                ->where('normalized_phone', $target)
                ->first();

            if ($indexedMatch) {
                return $indexedMatch;
            }

            return User::query()
                ->whereNull('normalized_phone')
                ->whereNotNull('phone')
                ->where('phone', 'like', "%{$target}%")
                ->get()
                ->first(fn (User $user): bool => $this->normalizePhone($user->phone) === $target);
        }

        return User::query()
            ->whereNotNull('phone')
            ->where('phone', 'like', "%{$target}%")
            ->get()
            ->first(fn (User $user): bool => $this->normalizePhone($user->phone) === $target);
    }

    /**
     * Step 1 (Nurse): Register walk-in patient, record Weight/BP/Temp vitals, and send directly to Doctor.
     *
     * @param  array<string, mixed>  $data
     */
    public function createWalkInVisit(array $data, ?Nurse $nurse = null): PatientVisit
    {
        return DB::transaction(function () use ($data, $nurse): PatientVisit {
            $visitDate = ! empty($data['visit_date']) ? (string) $data['visit_date'] : now()->toDateString();
            $nextToken = ((int) PatientVisit::query()
                ->whereDate('visit_date', $visitDate)
                ->lockForUpdate()
                ->max('token_number')) + 1;

            $matchedUser = ! empty($data['user_id'])
                ? User::query()->find($data['user_id'])
                : $this->findUserByPhone((string) $data['patient_phone']);

            $patientRecordService = app(PatientRecordService::class);
            $patient = $patientRecordService->findOrCreateForVisit($data, $matchedUser);

            $doctor = ! empty($data['doctor_id']) ? Doctor::query()->find($data['doctor_id']) : Doctor::query()->active()->first();
            $service = ! empty($data['service_id']) ? Service::query()->find($data['service_id']) : null;

            $consultationFee = isset($data['consultation_fee']) && $data['consultation_fee'] !== ''
                ? (float) $data['consultation_fee']
                : (float) ($doctor?->consultation_fee ?? $service?->price ?? 300);

            $status = isset($data['queue_status'])
                ? VisitQueueStatus::from((string) $data['queue_status'])
                : VisitQueueStatus::SentToDoctor;

            $visit = PatientVisit::query()->create([
                'visit_number' => 'VIS-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4)),
                'token_number' => $nextToken,
                'visit_date' => $visitDate,
                'user_id' => $matchedUser?->id,
                'patient_id' => $patient?->id,
                'doctor_id' => $doctor?->id,
                'nurse_id' => $nurse?->id ?? ($data['nurse_id'] ?? null),
                'service_id' => $service?->id,
                'patient_name' => $data['patient_name'],
                'patient_phone' => $data['patient_phone'],
                'patient_age' => isset($data['patient_age']) && $data['patient_age'] !== ''
                    ? (int) $data['patient_age']
                    : $matchedUser?->date_of_birth?->age,
                'patient_gender' => $data['patient_gender'] ?? $matchedUser?->gender,
                'visit_type' => $data['visit_type'] ?? 'walk_in',
                'queue_status' => $status,
                'weight_kg' => isset($data['weight_kg']) && $data['weight_kg'] !== '' ? (float) $data['weight_kg'] : null,
                'blood_pressure' => $data['blood_pressure'] ?? null,
                'temperature' => $data['temperature'] ?? null,
                'pulse_rate' => $data['pulse_rate'] ?? null,
                'spo2' => $data['spo2'] ?? null,
                'chief_complaint' => $data['chief_complaint'] ?? null,
                'consultation_fee' => $consultationFee,
                'injection_fee' => 0,
                'treatment_fee' => 0,
                'medicine_fee' => 0,
                'total_bill' => $consultationFee,
                'payment_mode' => 'cash',
                'payment_status' => 'unpaid',
            ]);

            if ($patient && (! empty($data['blood_pressure']) || ! empty($data['weight_kg']) || ! empty($data['temperature']) || ! empty($data['spo2']))) {
                $patientRecordService->recordVitals($patient, $data, $visit, auth()->user());
            }

            return $visit;
        });
    }

    /**
     * Nurse checks an online appointment in, records optional vitals, and sends patient to Doctor.
     *
     * @param  array<string, mixed>  $vitals
     */
    public function checkInAppointment(Appointment $appointment, ?Nurse $nurse = null, array $vitals = []): PatientVisit
    {
        $existing = PatientVisit::query()->where('appointment_id', $appointment->id)->first();
        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($appointment, $nurse, $vitals): PatientVisit {
            $visitDate = $appointment->appointment_date->toDateString();
            $nextToken = ((int) PatientVisit::query()
                ->whereDate('visit_date', $visitDate)
                ->lockForUpdate()
                ->max('token_number')) + 1;

            $matchedUser = $appointment->user_id
                ? $appointment->user
                : $this->findUserByPhone($appointment->patient_phone);

            $patientRecordService = app(PatientRecordService::class);
            $patient = $patientRecordService->findOrCreateForVisit([
                'patient_id' => $appointment->patient_id,
                'patient_name' => $appointment->patient_name,
                'patient_email' => $appointment->patient_email,
                'patient_phone' => $appointment->patient_phone,
                'patient_age' => $appointment->patient_age,
                'patient_gender' => $appointment->patient_gender,
            ], $matchedUser);

            $fee = (float) $appointment->consultation_fee;

            $visit = PatientVisit::query()->create([
                'visit_number' => 'VIS-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4)),
                'token_number' => $nextToken,
                'visit_date' => $visitDate,
                'user_id' => $matchedUser?->id,
                'patient_id' => $patient?->id,
                'appointment_id' => $appointment->id,
                'doctor_id' => $appointment->doctor_id,
                'nurse_id' => $nurse?->id,
                'service_id' => $appointment->service_id,
                'patient_name' => $appointment->patient_name,
                'patient_phone' => $appointment->patient_phone,
                'patient_age' => $appointment->patient_age,
                'patient_gender' => $appointment->patient_gender,
                'visit_type' => 'appointment',
                'queue_status' => VisitQueueStatus::SentToDoctor,
                'weight_kg' => isset($vitals['weight_kg']) && $vitals['weight_kg'] !== '' ? (float) $vitals['weight_kg'] : null,
                'blood_pressure' => $vitals['blood_pressure'] ?? null,
                'temperature' => $vitals['temperature'] ?? null,
                'pulse_rate' => $vitals['pulse_rate'] ?? null,
                'spo2' => $vitals['spo2'] ?? null,
                'chief_complaint' => $appointment->symptoms,
                'consultation_fee' => $fee,
                'injection_fee' => 0,
                'treatment_fee' => 0,
                'medicine_fee' => 0,
                'total_bill' => $fee,
                'payment_mode' => 'cash',
                'payment_status' => 'unpaid',
            ]);

            if ($appointment->status === AppointmentStatus::Pending) {
                $appointment->update(['status' => AppointmentStatus::Confirmed]);
            }

            return $visit;
        });
    }

    /**
     * Nurse updates vitals (Weight, BP, Temp, etc.) and sends the patient to Doctor.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateVitalsAndSendToDoctor(PatientVisit $visit, array $data, ?Nurse $nurse = null): PatientVisit
    {
        $visit->update([
            'nurse_id' => $nurse?->id ?? $visit->nurse_id,
            'doctor_id' => $data['doctor_id'] ?? $visit->doctor_id,
            'service_id' => $data['service_id'] ?? $visit->service_id,
            'weight_kg' => isset($data['weight_kg']) && $data['weight_kg'] !== '' ? (float) $data['weight_kg'] : $visit->weight_kg,
            'blood_pressure' => $data['blood_pressure'] ?? $visit->blood_pressure,
            'temperature' => $data['temperature'] ?? $visit->temperature,
            'pulse_rate' => $data['pulse_rate'] ?? $visit->pulse_rate,
            'spo2' => $data['spo2'] ?? $visit->spo2,
            'chief_complaint' => $data['chief_complaint'] ?? $visit->chief_complaint,
            'queue_status' => VisitQueueStatus::SentToDoctor,
        ]);

        return $visit->fresh(['doctor', 'nurse', 'service', 'prescriptions']);
    }

    /**
     * Step 2 (Doctor): Consult patient, prescribe Injections & Ordered Tablets, auto-calculate fees, and send notification to Nurse!
     *
     * @param  array<string, mixed>  $visitData
     * @param  list<array<string, mixed>>  $prescriptions
     */
    public function doctorConsultAndSendToNurse(PatientVisit $visit, array $visitData, array $prescriptions): PatientVisit
    {
        return DB::transaction(function () use ($visit, $visitData, $prescriptions): PatientVisit {
            $visit->prescriptions()->delete();

            $order = 1;
            $computedInjectionFee = 0.0;
            $computedMedicineFee = 0.0;

            foreach ($prescriptions as $row) {
                $name = trim((string) ($row['medicine_name'] ?? ''));
                if ($name === '') {
                    continue;
                }

                $type = trim((string) ($row['medicine_type'] ?? 'Tablet')) ?: 'Tablet';
                $qty = max(1, (int) ($row['quantity'] ?? 1));
                $unitPrice = round(max(0, (float) ($row['unit_price'] ?? 0)), 2);
                $lineTotal = round($unitPrice * $qty, 2);

                $rx = $visit->prescriptions()->create([
                    'sort_order' => $order++,
                    'medicine_name' => $name,
                    'medicine_type' => $type,
                    'dosage' => trim((string) ($row['dosage'] ?? ($type === 'Injection' ? '1 Dose' : '1-0-1'))) ?: '1-0-1',
                    'timing' => trim((string) ($row['timing'] ?? ($type === 'Injection' ? 'At Clinic' : 'After Food'))) ?: 'After Food',
                    'duration' => trim((string) ($row['duration'] ?? ($type === 'Injection' ? 'Stat' : '3 Days'))) ?: '3 Days',
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                    'instructions' => trim((string) ($row['instructions'] ?? '')) ?: null,
                    'is_given' => false,
                ]);

                if ($rx->isInjection()) {
                    $computedInjectionFee += $lineTotal;
                } else {
                    $computedMedicineFee += $lineTotal;
                }
            }

            $consultationFee = round((float) ($visitData['consultation_fee'] ?? $visit->consultation_fee ?? 0), 2);
            $injectionFee = isset($visitData['injection_fee']) && $visitData['injection_fee'] !== '' && (float) $visitData['injection_fee'] > 0
                ? round((float) $visitData['injection_fee'], 2)
                : round($computedInjectionFee, 2);
            $medicineFee = isset($visitData['medicine_fee']) && $visitData['medicine_fee'] !== '' && (float) $visitData['medicine_fee'] > 0
                ? round((float) $visitData['medicine_fee'], 2)
                : round($computedMedicineFee, 2);
            $treatmentFee = round((float) ($visitData['treatment_fee'] ?? $visit->treatment_fee ?? 0), 2);
            $totalBill = round($consultationFee + $injectionFee + $medicineFee + $treatmentFee, 2);

            $nextStatus = isset($visitData['queue_status'])
                ? VisitQueueStatus::from((string) $visitData['queue_status'])
                : VisitQueueStatus::NurseAction;

            $visit->update([
                'doctor_id' => $visitData['doctor_id'] ?? $visit->doctor_id,
                'service_id' => $visitData['service_id'] ?? $visit->service_id,
                'queue_status' => $nextStatus,
                'chief_complaint' => $visitData['chief_complaint'] ?? $visit->chief_complaint,
                'diagnosis' => $visitData['diagnosis'] ?? null,
                'doctor_notes' => $visitData['doctor_notes'] ?? null,
                'nurse_instructions' => $visitData['nurse_instructions'] ?? null,
                'follow_up_date' => ! empty($visitData['follow_up_date']) ? $visitData['follow_up_date'] : null,
                'consultation_fee' => $consultationFee,
                'injection_fee' => $injectionFee,
                'treatment_fee' => $treatmentFee,
                'medicine_fee' => $medicineFee,
                'total_bill' => $totalBill,
                'nurse_notified_at' => $nextStatus === VisitQueueStatus::NurseAction ? now() : $visit->nurse_notified_at,
            ]);

            return $visit->fresh(['doctor', 'nurse', 'service', 'prescriptions', 'user']);
        });
    }

    /**
     * Step 3 (Nurse): Give prescribed injections & tablets, finalize bill (Doctor + Injection + Tablet fees), and complete visit!
     *
     * @param  array<string, mixed>  $data
     * @param  list<int>  $givenPrescriptionIds
     */
    public function nurseCompleteAndBill(PatientVisit $visit, array $data, array $givenPrescriptionIds = [], ?Nurse $nurse = null): PatientVisit
    {
        return DB::transaction(function () use ($visit, $data, $givenPrescriptionIds, $nurse): PatientVisit {
            if ($givenPrescriptionIds !== []) {
                $visit->prescriptions()->update(['is_given' => false]);
                $visit->prescriptions()->whereIn('id', $givenPrescriptionIds)->update(['is_given' => true]);
            } else {
                $visit->prescriptions()->update(['is_given' => true]);
            }

            $consultationFee = round((float) ($data['consultation_fee'] ?? $visit->consultation_fee ?? 0), 2);
            $injectionFee = round((float) ($data['injection_fee'] ?? $visit->injection_fee ?? 0), 2);
            $medicineFee = round((float) ($data['medicine_fee'] ?? $visit->medicine_fee ?? 0), 2);
            $treatmentFee = round((float) ($data['treatment_fee'] ?? $visit->treatment_fee ?? 0), 2);
            $totalBill = round($consultationFee + $injectionFee + $medicineFee + $treatmentFee, 2);

            $visit->update([
                'nurse_id' => $nurse?->id ?? $visit->nurse_id,
                'consultation_fee' => $consultationFee,
                'injection_fee' => $injectionFee,
                'medicine_fee' => $medicineFee,
                'treatment_fee' => $treatmentFee,
                'total_bill' => $totalBill,
                'payment_mode' => $data['payment_mode'] ?? 'cash',
                'payment_status' => $data['payment_status'] ?? 'paid',
                'queue_status' => VisitQueueStatus::Completed,
                'nurse_completed_at' => now(),
            ]);

            if ($visit->appointment && $visit->appointment->status !== AppointmentStatus::Completed) {
                $visit->appointment->update(['status' => AppointmentStatus::Completed]);
            }

            return $visit->fresh(['doctor', 'nurse', 'service', 'prescriptions', 'user']);
        });
    }

    /**
     * Admin unified save method (keeps backward compatibility with admin/visits/{visit} update).
     *
     * @param  array<string, mixed>  $visitData
     * @param  list<array<string, mixed>>  $prescriptions
     */
    public function saveConsultation(PatientVisit $visit, array $visitData, array $prescriptions): PatientVisit
    {
        return DB::transaction(function () use ($visit, $visitData, $prescriptions): PatientVisit {
            $consultationFee = round((float) ($visitData['consultation_fee'] ?? 0), 2);
            $injectionFee = round((float) ($visitData['injection_fee'] ?? $visit->injection_fee ?? 0), 2);
            $treatmentFee = round((float) ($visitData['treatment_fee'] ?? 0), 2);
            $medicineFee = round((float) ($visitData['medicine_fee'] ?? 0), 2);
            $totalBill = round($consultationFee + $injectionFee + $treatmentFee + $medicineFee, 2);

            $visit->update([
                'doctor_id' => $visitData['doctor_id'] ?? $visit->doctor_id,
                'service_id' => $visitData['service_id'] ?? $visit->service_id,
                'queue_status' => VisitQueueStatus::from((string) $visitData['queue_status']),
                'blood_pressure' => $visitData['blood_pressure'] ?? null,
                'temperature' => $visitData['temperature'] ?? null,
                'pulse_rate' => $visitData['pulse_rate'] ?? null,
                'weight_kg' => isset($visitData['weight_kg']) && $visitData['weight_kg'] !== '' ? (float) $visitData['weight_kg'] : null,
                'spo2' => $visitData['spo2'] ?? null,
                'chief_complaint' => $visitData['chief_complaint'] ?? null,
                'diagnosis' => $visitData['diagnosis'] ?? null,
                'doctor_notes' => $visitData['doctor_notes'] ?? null,
                'nurse_instructions' => $visitData['nurse_instructions'] ?? $visit->nurse_instructions,
                'follow_up_date' => ! empty($visitData['follow_up_date']) ? $visitData['follow_up_date'] : null,
                'consultation_fee' => $consultationFee,
                'injection_fee' => $injectionFee,
                'treatment_fee' => $treatmentFee,
                'medicine_fee' => $medicineFee,
                'total_bill' => $totalBill,
                'payment_mode' => $visitData['payment_mode'] ?? 'cash',
                'payment_status' => $visitData['payment_status'] ?? 'paid',
            ]);

            $visit->prescriptions()->delete();

            $order = 1;
            foreach ($prescriptions as $row) {
                $name = trim((string) ($row['medicine_name'] ?? ''));
                if ($name === '') {
                    continue;
                }

                $qty = max(1, (int) ($row['quantity'] ?? 1));
                $unitPrice = round(max(0, (float) ($row['unit_price'] ?? 0)), 2);

                $visit->prescriptions()->create([
                    'sort_order' => $order++,
                    'medicine_name' => $name,
                    'medicine_type' => trim((string) ($row['medicine_type'] ?? 'Tablet')) ?: 'Tablet',
                    'dosage' => trim((string) ($row['dosage'] ?? '1-0-1')) ?: '1-0-1',
                    'timing' => trim((string) ($row['timing'] ?? 'After Food')) ?: 'After Food',
                    'duration' => trim((string) ($row['duration'] ?? '3 Days')) ?: '3 Days',
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => round($unitPrice * $qty, 2),
                    'instructions' => trim((string) ($row['instructions'] ?? '')) ?: null,
                ]);
            }

            if (
                $visit->appointment
                && $visit->queue_status === VisitQueueStatus::Completed
                && $visit->appointment->status !== AppointmentStatus::Completed
            ) {
                $visit->appointment->update(['status' => AppointmentStatus::Completed]);
            }

            return $visit->fresh(['doctor', 'nurse', 'service', 'prescriptions', 'user']);
        });
    }

    /**
     * Fetch chronological visit history for a patient matched by user_id or normalized phone.
     *
     * @return Collection<int, PatientVisit>
     */
    public function getHistoryForUser(User $user): Collection
    {
        $userDigits = $this->normalizePhone($user->phone);

        return PatientVisit::query()
            ->with(['doctor', 'nurse', 'service', 'prescriptions'])
            ->where(function ($query) use ($user, $userDigits): void {
                $query->where('user_id', $user->id);

                if ($userDigits !== '') {
                    $query->orWhere('patient_phone', 'like', "%{$userDigits}%");
                }
            })
            ->latest('visit_date')
            ->latest('id')
            ->get();
    }

    /**
     * Fetch prior clinic visits for a given visit's patient (excluding the current visit).
     *
     * @return Collection<int, PatientVisit>
     */
    public function getPreviousVisits(PatientVisit $visit): Collection
    {
        $digits = $this->normalizePhone($visit->patient_phone);

        return PatientVisit::query()
            ->with(['doctor', 'nurse', 'service', 'prescriptions'])
            ->where('id', '!=', $visit->id)
            ->where(function ($query) use ($visit, $digits): void {
                if ($visit->user_id) {
                    $query->where('user_id', $visit->user_id);
                }

                if ($digits !== '') {
                    $visit->user_id
                        ? $query->orWhere('patient_phone', 'like', "%{$digits}%")
                        : $query->where('patient_phone', 'like', "%{$digits}%");
                }
            })
            ->latest('visit_date')
            ->latest('id')
            ->limit(10)
            ->get();
    }
}
