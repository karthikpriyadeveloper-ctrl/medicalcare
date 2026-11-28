<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Patient extends Model
{
    use Auditable, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'patient_code',
        'user_id',
        'name',
        'email',
        'phone',
        'normalized_phone',
        'date_of_birth',
        'age',
        'gender',
        'blood_group',
        'address',
        'emergency_contact_name',
        'emergency_contact_phone',
        'allergies',
        'chronic_conditions',
        'insurance_provider',
        'insurance_number',
        'notes',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'age' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $patient): void {
            if (empty($patient->patient_code)) {
                $patient->patient_code = 'PAT-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
            }
        });

        static::saving(function (self $patient): void {
            if ($patient->isDirty('phone') || ($patient->phone !== null && $patient->normalized_phone === null)) {
                $normalized = User::normalizePhone($patient->phone);
                $patient->normalized_phone = $normalized !== '' ? $normalized : null;
            }

            if ($patient->age === null && $patient->date_of_birth !== null) {
                $patient->age = $patient->date_of_birth->age;
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vitalRecords(): HasMany
    {
        return $this->hasMany(VitalRecord::class)->latest('recorded_at')->latest('id');
    }

    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class)->latest('recorded_at')->latest('id');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(PatientVisit::class)->latest('visit_date')->latest('id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class)->latest('appointment_date')->latest('id');
    }

    public function doctorOrders(): HasMany
    {
        return $this->hasMany(DoctorOrder::class)->latest('id');
    }

    public function labOrders(): HasMany
    {
        return $this->hasMany(LabOrder::class)->latest('id');
    }

    public function clinicInvoices(): HasMany
    {
        return $this->hasMany(ClinicInvoice::class)->latest('issue_date')->latest('id');
    }
}
