<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DoctorOrder extends Model
{
    use Auditable, HasFactory;

    /**
     * @var array<string, string>
     */
    public const ORDER_TYPES = [
        'injection' => 'Injection / IV',
        'nursing' => 'Nursing Care',
        'procedure' => 'Clinic Procedure / Dressing',
        'medication' => 'In-Clinic Medication',
        'lab' => 'Diagnostic / Lab Prep',
        'follow_up' => 'Follow-Up Monitoring',
    ];

    /**
     * @var array<string, string>
     */
    public const PRIORITIES = [
        'routine' => 'Routine',
        'urgent' => 'Urgent',
        'stat' => 'STAT (Immediate)',
    ];

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        'pending' => 'Pending',
        'in_progress' => 'In Progress',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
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
        'assigned_to',
        'completed_by',
        'order_type',
        'priority',
        'status',
        'title',
        'instructions',
        'execution_notes',
        'due_at',
        'started_at',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $order): void {
            if (empty($order->order_number)) {
                $order->order_number = 'DORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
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

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'pending' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'in_progress' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            'completed' => 'bg-success-subtle text-success-emphasis border border-success-subtle',
            'cancelled' => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
            default => 'bg-light text-dark border',
        };
    }

    public function priorityBadgeClass(): string
    {
        return match ($this->priority) {
            'stat' => 'bg-danger text-white',
            'urgent' => 'bg-warning text-dark',
            default => 'bg-light text-secondary border',
        };
    }
}
