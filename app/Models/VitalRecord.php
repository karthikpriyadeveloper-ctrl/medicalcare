<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VitalRecord extends Model
{
    use Auditable, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'patient_id',
        'patient_visit_id',
        'recorded_by',
        'blood_pressure_systolic',
        'blood_pressure_diastolic',
        'blood_pressure',
        'temperature',
        'pulse_rate',
        'respiratory_rate',
        'spo2',
        'weight_kg',
        'height_cm',
        'bmi',
        'blood_glucose',
        'notes',
        'recorded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'blood_pressure_systolic' => 'integer',
            'blood_pressure_diastolic' => 'integer',
            'temperature' => 'decimal:2',
            'pulse_rate' => 'integer',
            'respiratory_rate' => 'integer',
            'spo2' => 'integer',
            'weight_kg' => 'decimal:2',
            'height_cm' => 'decimal:2',
            'bmi' => 'decimal:2',
            'blood_glucose' => 'decimal:2',
            'recorded_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $vital): void {
            if ($vital->blood_pressure_systolic && $vital->blood_pressure_diastolic && empty($vital->blood_pressure)) {
                $vital->blood_pressure = "{$vital->blood_pressure_systolic}/{$vital->blood_pressure_diastolic} mmHg";
            }

            if ($vital->weight_kg && $vital->height_cm && (float) $vital->height_cm > 0) {
                $heightMeters = (float) $vital->height_cm / 100;
                $vital->bmi = round((float) $vital->weight_kg / ($heightMeters * $heightMeters), 2);
            }

            if ($vital->recorded_at === null) {
                $vital->recorded_at = now();
            }
        });
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(PatientVisit::class, 'patient_visit_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
