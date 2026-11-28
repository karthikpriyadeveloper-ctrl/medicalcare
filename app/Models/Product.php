<?php

namespace App\Models;

use App\Enums\ProductStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'sku',
        'image',
        'short_description',
        'description',
        'price',
        'discount_price',
        'stock_quantity',
        'status',
        'requires_prescription',
        'is_featured',
        'manufacturer',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'discount_price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'status' => ProductStatus::class,
            'requires_prescription' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', ProductStatus::Active->value);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function getEffectivePriceAttribute(): float
    {
        if ($this->discount_price !== null && (float) $this->discount_price > 0 && (float) $this->discount_price < (float) $this->price) {
            return (float) $this->discount_price;
        }

        return (float) $this->price;
    }

    public function getDiscountPercentageAttribute(): int
    {
        if ($this->discount_price !== null && (float) $this->discount_price > 0 && (float) $this->discount_price < (float) $this->price) {
            return (int) round((((float) $this->price - (float) $this->discount_price) / (float) $this->price) * 100);
        }

        return 0;
    }

    public function isInStock(): bool
    {
        return $this->status === ProductStatus::Active && $this->stock_quantity > 0;
    }

    public function getImageUrlAttribute(): string
    {
        if ($this->image) {
            if (str_starts_with($this->image, 'http')) {
                return $this->image;
            }

            return asset('storage/' . $this->image);
        }

        return asset('images/product-placeholder.svg');
    }
}
