<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PharmacyBatch extends Model
{
    use Auditable, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'pharmacy_medicine_id',
        'supplier_id',
        'batch_number',
        'supplier_name',
        'expiry_date',
        'quantity_received',
        'quantity_available',
        'cost_price',
        'unit_price',
        'received_by',
        'received_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
            'quantity_received' => 'integer',
            'quantity_available' => 'integer',
            'cost_price' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'received_at' => 'datetime',
        ];
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(PharmacyMedicine::class, 'pharmacy_medicine_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function isExpired(): bool
    {
        return $this->expiry_date !== null && $this->expiry_date->isBefore(now()->startOfDay());
    }

    public function isExpiringSoon(int $days = 30): bool
    {
        if ($this->expiry_date === null || $this->isExpired()) {
            return false;
        }

        return $this->expiry_date->lte(now()->addDays($days)->endOfDay());
    }
}
