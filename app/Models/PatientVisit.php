<?php

namespace App\Models;

use App\Enums\VisitQueueStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PatientVisit extends Model
{
    use Auditable, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'visit_number',
        'token_number',
        'visit_date',
        'user_id',
        'patient_id',
        'appointment_id',
        'doctor_id',
        'nurse_id',
        'service_id',
        'patient_name',
        'patient_phone',
        'patient_age',
        'patient_gender',
        'visit_type',
        'queue_status',
        'blood_pressure',
        'temperature',
        'pulse_rate',
        'weight_kg',
        'spo2',
        'chief_complaint',
        'diagnosis',
        'doctor_notes',
        'nurse_instructions',
        'follow_up_date',
        'consultation_fee',
        'injection_fee',
        'treatment_fee',
        'medicine_fee',
        'total_bill',
        'payment_mode',
        'payment_status',
        'nurse_notified_at',
        'nurse_completed_at',
        'bill_sent_whatsapp_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'token_number' => 'integer',
            'visit_date' => 'date',
            'patient_age' => 'integer',
            'queue_status' => VisitQueueStatus::class,
            'weight_kg' => 'decimal:2',
            'follow_up_date' => 'date',
            'consultation_fee' => 'decimal:2',
            'injection_fee' => 'decimal:2',
            'treatment_fee' => 'decimal:2',
            'medicine_fee' => 'decimal:2',
            'total_bill' => 'decimal:2',
            'nurse_notified_at' => 'datetime',
            'nurse_completed_at' => 'datetime',
            'bill_sent_whatsapp_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function nurse(): BelongsTo
    {
        return $this->belongsTo(Nurse::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(VisitPrescription::class)->orderBy('sort_order');
    }

    public function doctorOrders(): HasMany
    {
        return $this->hasMany(DoctorOrder::class)->latest('id');
    }

    /**
     * Build a pre-filled WhatsApp share link containing visit summary, injections, ordered tablets & itemized bill.
     */
    public function whatsappShareUrl(?string $clinicName = null): string
    {
        $this->loadMissing(['doctor', 'nurse', 'service', 'prescriptions']);
        $clinic = $clinicName ?: WebsiteSetting::getValue('clinic_name', 'Medicare Family Clinic');

        $lines = [
            "*{$clinic} - Prescription & Bill Receipt*",
            "Visit #: {$this->visit_number}" . ($this->token_number ? " (Token #{$this->token_number})" : ''),
            'Date: ' . $this->visit_date->format('d M Y'),
            "Patient: {$this->patient_name}" . ($this->patient_age ? " ({$this->patient_age}y)" : ''),
        ];

        if ($this->doctor) {
            $lines[] = "Doctor: {$this->doctor->name}";
        }
        if ($this->nurse) {
            $lines[] = "Nurse: {$this->nurse->name}";
        }

        $vitals = array_filter([
            $this->weight_kg ? "Weight: {$this->weight_kg}kg" : null,
            $this->blood_pressure ? "BP: {$this->blood_pressure}" : null,
            $this->temperature ? "Temp: {$this->temperature}F" : null,
        ]);
        if ($vitals !== []) {
            $lines[] = 'Vitals: ' . implode(' | ', $vitals);
        }

        if ($this->diagnosis) {
            $lines[] = "Diagnosis: {$this->diagnosis}";
        }

        $injections = $this->prescriptions->filter(fn (VisitPrescription $p): bool => $p->isInjection());
        $tablets = $this->prescriptions->filter(fn (VisitPrescription $p): bool => ! $p->isInjection());

        if ($injections->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '*Injections / Procedures:*';
            foreach ($injections as $idx => $inj) {
                $lines[] = ($idx + 1) . ". {$inj->medicine_name}" . ($inj->instructions ? " ({$inj->instructions})" : '');
            }
        }

        if ($tablets->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '*Tablets / Medicines (In Order):*';
            foreach ($tablets->values() as $idx => $rx) {
                $row = ($idx + 1) . ". {$rx->medicine_name} ({$rx->medicine_type}) - {$rx->dosage} | {$rx->timing} | {$rx->duration} | Qty: {$rx->quantity}";
                if ($rx->instructions) {
                    $row .= " ({$rx->instructions})";
                }
                $lines[] = $row;
            }
        }

        if ($this->follow_up_date) {
            $lines[] = '';
            $lines[] = 'Next Follow-up: ' . $this->follow_up_date->format('d M Y');
        }

        $lines[] = '';
        $lines[] = '*Bill Summary:*';
        $lines[] = 'Doctor Fee: INR ' . number_format((float) $this->consultation_fee, 2);
        if ((float) $this->injection_fee > 0) {
            $lines[] = 'Injection Fee: INR ' . number_format((float) $this->injection_fee, 2);
        }
        if ((float) $this->medicine_fee > 0) {
            $lines[] = 'Tablet / Medicine Fee: INR ' . number_format((float) $this->medicine_fee, 2);
        }
        if ((float) $this->treatment_fee > 0) {
            $lines[] = 'Other / Lab Fee: INR ' . number_format((float) $this->treatment_fee, 2);
        }
        $lines[] = '*Grand Total: INR ' . number_format((float) $this->total_bill, 2) . ' (' . strtoupper($this->payment_status) . ' - ' . strtoupper($this->payment_mode) . ')*';

        $digits = preg_replace('/\D+/', '', (string) $this->patient_phone) ?: '';
        if (strlen($digits) === 10) {
            $digits = '91' . $digits;
        }

        $baseUrl = $digits !== '' ? "https://wa.me/{$digits}" : 'https://wa.me/';

        return $baseUrl . '?text=' . rawurlencode(implode("\n", $lines));
    }
}
