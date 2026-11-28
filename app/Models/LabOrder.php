<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class LabOrder extends Model
{
    use Auditable, HasFactory;

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        'ordered' => 'Ordered',
        'sample_collected' => 'Sample Collected',
        'in_progress' => 'Testing In Progress',
        'completed' => 'Report Ready',
        'cancelled' => 'Cancelled',
    ];

    /**
     * @var array<string, string>
     */
    public const PRIORITIES = [
        'routine' => 'Routine',
        'urgent' => 'Urgent',
        'stat' => 'STAT',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_number',
        'patient_id',
        'patient_visit_id',
        'doctor_id',
        'ordered_by',
        'processed_by',
        'priority',
        'status',
        'clinical_notes',
        'sample_collected_at',
        'completed_at',
        'report_path',
        'report_original_name',
        'total_amount',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sample_collected_at' => 'datetime',
            'completed_at' => 'datetime',
            'total_amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $order): void {
            if (empty($order->order_number)) {
                $order->order_number = 'LAB-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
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

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function orderedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ordered_by');
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(LabOrderItem::class);
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'ordered' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'sample_collected' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            'in_progress' => 'bg-primary-subtle text-primary-emphasis border border-primary-subtle',
            'completed' => 'bg-success-subtle text-success-emphasis border border-success-subtle',
            'cancelled' => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
            default => 'bg-light text-dark border',
        };
    }
}
