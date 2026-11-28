<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisitPrescription extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'patient_visit_id',
        'sort_order',
        'medicine_name',
        'medicine_type',
        'dosage',
        'timing',
        'duration',
        'quantity',
        'unit_price',
        'line_total',
        'instructions',
        'is_given',
        'dispensed_quantity',
        'dispensed_at',
        'dispensed_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
            'is_given' => 'boolean',
            'dispensed_quantity' => 'integer',
            'dispensed_at' => 'datetime',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(PatientVisit::class, 'patient_visit_id');
    }

    public function dispensedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispensed_by');
    }

    public function isInjection(): bool
    {
        return in_array(strtolower($this->medicine_type), ['injection', 'nebulization', 'dressing', 'drip'], true);
    }
}
