<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Doctor;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AppointmentService
{
    /**
     * Get all discrete slots for a doctor on a given date with booking status.
     *
     * @return list<array{value: string, label: string, available: bool}>
     */
    public function getSlotsForDate(Doctor $doctor, string $date): array
    {
        $parsedDate = Carbon::parse($date);
        $dayName = $parsedDate->format('l');

        $schedules = $doctor->schedules()
            ->where('day_of_week', $dayName)
            ->where('is_active', true)
            ->orderBy('start_time')
            ->get();

        if ($schedules->isEmpty()) {
            $availableDays = $doctor->available_days ?? [];
            if (! in_array($dayName, $availableDays, true)) {
                return [];
            }

            $defaultSlots = [];
            $cursor = Carbon::createFromFormat('H:i:s', '09:00:00');
            $end = Carbon::createFromFormat('H:i:s', '17:00:00');
            while ($cursor->copy()->addMinutes(30)->lte($end)) {
                $defaultSlots[] = [
                    'value' => $cursor->format('H:i:s'),
                    'label' => $cursor->format('h:i A'),
                ];
                $cursor->addMinutes(30);
            }
            $rawSlots = $defaultSlots;
        } else {
            $rawSlots = [];
            foreach ($schedules as $schedule) {
                foreach ($schedule->generateTimeSlots() as $slot) {
                    $rawSlots[$slot['value']] = $slot;
                }
            }
            ksort($rawSlots);
            $rawSlots = array_values($rawSlots);
        }

        $bookedTimes = Appointment::query()
            ->where('doctor_id', $doctor->id)
            ->whereDate('appointment_date', $parsedDate->toDateString())
            ->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->pluck('appointment_time')
            ->map(fn (string $time): string => substr($time, 0, 5))
            ->all();

        $isToday = $parsedDate->isToday();
        $nowTime = now()->format('H:i');

        return array_map(function (array $slot) use ($bookedTimes, $isToday, $nowTime): array {
            $slotShort = substr($slot['value'], 0, 5);
            $isBooked = in_array($slotShort, $bookedTimes, true);
            $isPast = $isToday && $slotShort <= $nowTime;

            return [
                'value' => $slot['value'],
                'label' => $slot['label'],
                'available' => ! $isBooked && ! $isPast,
            ];
        }, $rawSlots);
    }

    /**
     * Book an appointment atomically while preventing double-booking.
     *
     * @param  array<string, mixed>  $data
     */
    public function bookAppointment(Doctor $doctor, array $data, ?int $userId = null): Appointment
    {
        if (! $doctor->is_active) {
            throw new InvalidArgumentException('Selected doctor is currently unavailable.');
        }

        $date = Carbon::parse((string) $data['appointment_date'])->toDateString();
        $time = strlen((string) $data['appointment_time']) === 5
            ? $data['appointment_time'] . ':00'
            : (string) $data['appointment_time'];

        $availableSlots = $this->getSlotsForDate($doctor, $date);
        $matchedSlot = collect($availableSlots)->firstWhere('value', $time);

        if (! $matchedSlot) {
            throw new InvalidArgumentException('The doctor is not scheduled on the selected date or time slot.');
        }

        if (! $matchedSlot['available']) {
            throw new InvalidArgumentException('This time slot is already booked or unavailable. Please choose another slot.');
        }

        return DB::transaction(function () use ($doctor, $data, $userId, $date, $time): Appointment {
            $conflict = Appointment::query()
                ->where('doctor_id', $doctor->id)
                ->whereDate('appointment_date', $date)
                ->where('appointment_time', $time)
                ->where('status', '!=', AppointmentStatus::Cancelled->value)
                ->lockForUpdate()
                ->exists();

            if ($conflict) {
                throw new InvalidArgumentException('This time slot was just booked by another patient. Please select a different time.');
            }

            return Appointment::query()->create([
                'appointment_number' => 'APT-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
                'user_id' => $userId,
                'doctor_id' => $doctor->id,
                'service_id' => $data['service_id'] ?? null,
                'specialization' => $data['specialization'] ?? $doctor->specialization,
                'appointment_date' => $date,
                'appointment_time' => $time,
                'patient_name' => $data['patient_name'],
                'patient_email' => $data['patient_email'],
                'patient_phone' => $data['patient_phone'],
                'patient_age' => $data['patient_age'] ?? null,
                'patient_gender' => $data['patient_gender'] ?? null,
                'symptoms' => $data['symptoms'],
                'status' => AppointmentStatus::Pending,
                'consultation_fee' => $doctor->consultation_fee,
            ]);
        });
    }
}
