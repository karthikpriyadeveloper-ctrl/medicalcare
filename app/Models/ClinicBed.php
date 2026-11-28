<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicBed extends Model
{
    use Auditable, HasFactory;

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
        'clinic_room_id',
        'bed_number',
        'status',
        'patient_id',
        'admitted_at',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'admitted_at' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(ClinicRoom::class, 'clinic_room_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}
