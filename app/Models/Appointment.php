<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appointment extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'appointment_number',
        'user_id',
        'doctor_id',
        'service_id',
        'specialization',
        'appointment_date',
        'appointment_time',
        'preferred_time_label',
        'patient_name',
        'patient_email',
        'patient_phone',
        'patient_age',
        'patient_gender',
        'symptoms',
        'status',
        'notes',
        'consultation_fee',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'appointment_date' => 'date',
            'status' => AppointmentStatus::class,
            'patient_age' => 'integer',
            'consultation_fee' => 'decimal:2',
        ];
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function getDisplayTimeAttribute(): string
    {
        if (filled($this->preferred_time_label)) {
            return (string) $this->preferred_time_label;
        }

        if (filled($this->appointment_time)) {
            try {
                return \Carbon\Carbon::parse((string) $this->appointment_time)->format('h:i A');
            } catch (\Throwable) {
                return (string) $this->appointment_time;
            }
        }

        return 'Flexible';
    }
}
