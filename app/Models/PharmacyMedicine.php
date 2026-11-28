<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class PharmacyMedicine extends Model
{
    use Auditable, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sku',
        'name',
        'brand',
        'generic_name',
        'category',
        'strength',
        'default_dosage',
        'default_timing',
        'default_duration',
        'manufacturer',
        'supplier_id',
        'purchase_price',
        'unit_price',
        'reorder_level',
        'requires_prescription',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'reorder_level' => 'integer',
            'requires_prescription' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function isInjectionOrProcedure(): bool
    {
        return in_array(strtolower($this->category), ['injection', 'nebulization', 'dressing', 'drip'], true);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(PharmacyBatch::class)->orderBy('expiry_date');
    }

    public function activeBatches(): HasMany
    {
        return $this->hasMany(PharmacyBatch::class)
            ->where('quantity_available', '>', 0)
            ->whereDate('expiry_date', '>=', now()->toDateString())
            ->orderBy('expiry_date');
    }

    public function dispensations(): HasMany
    {
        return $this->hasMany(PrescriptionDispensation::class)->latest('dispensed_at');
    }

    public function availableStock(): int
    {
        if ($this->relationLoaded('batches')) {
            return (int) $this->batches
                ->filter(fn (PharmacyBatch $b): bool => $b->quantity_available > 0 && ! $b->isExpired())
                ->sum('quantity_available');
        }

        return (int) $this->activeBatches()->sum('quantity_available');
    }

    public function isLowStock(): bool
    {
        return $this->availableStock() <= $this->reorder_level;
    }

    public function nextExpiryDate(): ?Carbon
    {
        if ($this->relationLoaded('batches')) {
            $batch = $this->batches
                ->filter(fn (PharmacyBatch $b): bool => $b->quantity_available > 0 && ! $b->isExpired())
                ->sortBy('expiry_date')
                ->first();

            return $batch?->expiry_date;
        }

        return $this->activeBatches()->first()?->expiry_date;
    }
}
