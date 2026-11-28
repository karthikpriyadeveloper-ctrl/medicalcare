<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicalRecord extends Model
{
    use Auditable, HasFactory;

    /**
     * @var list<string>
     */
    public const RECORD_TYPES = [
        'consultation' => 'Consultation Note',
        'diagnosis' => 'Diagnosis',
        'allergy' => 'Allergy Alert',
        'surgery' => 'Past Surgery / Procedure',
        'immunization' => 'Immunization / Vaccination',
        'chronic_condition' => 'Chronic Condition',
        'external_report' => 'External Report / Scan',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'patient_id',
        'patient_visit_id',
        'doctor_id',
        'created_by',
        'record_type',
        'title',
        'summary',
        'diagnosis_code',
        'treatment_plan',
        'attachment_path',
        'attachment_original_name',
        'is_confidential',
        'recorded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_confidential' => 'boolean',
            'recorded_at' => 'datetime',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(PatientVisit::class, 'patient_visit_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
