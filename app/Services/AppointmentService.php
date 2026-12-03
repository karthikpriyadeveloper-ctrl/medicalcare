<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Doctor;
use Carbon\Carbon;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AppointmentService
{
    /**
     * Standard clinic time preferences shown on the public appointment request form.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function defaultTimeOptions(): array
    {
        return [
            ['value' => '09:00:00', 'label' => '09:00 AM'],
            ['value' => '09:30:00', 'label' => '09:30 AM'],
            ['value' => '10:00:00', 'label' => '10:00 AM'],
            ['value' => '10:30:00', 'label' => '10:30 AM'],
            ['value' => '11:00:00', 'label' => '11:00 AM'],
            ['value' => '11:30:00', 'label' => '11:30 AM'],
            ['value' => '12:00:00', 'label' => '12:00 PM'],
            ['value' => '14:00:00', 'label' => '02:00 PM'],
            ['value' => '14:30:00', 'label' => '02:30 PM'],
            ['value' => '15:00:00', 'label' => '03:00 PM'],
            ['value' => '15:30:00', 'label' => '03:30 PM'],
            ['value' => '16:00:00', 'label' => '04:00 PM'],
            ['value' => '16:30:00', 'label' => '04:30 PM'],
            ['value' => '17:00:00', 'label' => '05:00 PM'],
            ['value' => '17:30:00', 'label' => '05:30 PM'],
            ['value' => '18:00:00', 'label' => '06:00 PM'],
            ['value' => '18:30:00', 'label' => '06:30 PM'],
            ['value' => '19:00:00', 'label' => '07:00 PM'],
        ];
    }

    /**
     * Submit a public appointment request cleanly without blocking patients on rigid schedule tables.
     *
     * @param  array<string, mixed>  $data
     */
    public function createRequest(Doctor $doctor, array $data): Appointment
    {
        if (! $doctor->is_active) {
            throw new InvalidArgumentException('Selected doctor is currently unavailable.');
        }

        $date = Carbon::parse((string) $data['appointment_date'])->toDateString();
        $rawTime = trim((string) $data['appointment_time']);

        try {
            $parsedTime = Carbon::parse($rawTime);
            $normalizedTime = $parsedTime->format('H:i:s');
            $timeLabel = $parsedTime->format('h:i A');
        } catch (\Throwable) {
            $normalizedTime = '10:00:00';
            $timeLabel = $rawTime !== '' ? $rawTime : '10:00 AM';
        }

        return Appointment::query()->create([
            'appointment_number' => 'APT-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
            'user_id' => null,
            'doctor_id' => $doctor->id,
            'service_id' => $data['service_id'] ?? null,
            'specialization' => $doctor->specialization,
            'appointment_date' => $date,
            'appointment_time' => $normalizedTime,
            'preferred_time_label' => $timeLabel,
            'patient_name' => trim((string) $data['patient_name']),
            'patient_email' => trim((string) $data['patient_email']),
            'patient_phone' => trim((string) $data['patient_phone']),
            'symptoms' => trim((string) ($data['message'] ?? $data['symptoms'] ?? 'General consultation request')),
            'status' => AppointmentStatus::Pending,
            'consultation_fee' => $doctor->consultation_fee,
        ]);
    }
}
