<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClinicRoom extends Model
{
    use Auditable, HasFactory;

    /**
     * @var array<string, string>
     */
    public const ROOM_TYPES = [
        'consultation' => 'Consultation Room',
        'ward' => 'General Ward',
        'private' => 'Private Room',
        'icu' => 'ICU / Observation',
        'procedure' => 'Procedure / Dressing Room',
        'lab' => 'Laboratory Room',
        'emergency' => 'Emergency Bay',
    ];

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        'available' => 'Available',
        'occupied' => 'Occupied',
        'maintenance' => 'Maintenance',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_number',
        'name',
        'room_type',
        'department_id',
        'floor',
        'bed_capacity',
        'daily_charge',
        'status',
        'notes',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bed_capacity' => 'integer',
            'daily_charge' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function beds(): HasMany
    {
        return $this->hasMany(ClinicBed::class)->orderBy('bed_number');
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'available' => 'bg-success-subtle text-success-emphasis border border-success-subtle',
            'occupied' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'maintenance' => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
            default => 'bg-light text-dark border',
        };
    }
}
