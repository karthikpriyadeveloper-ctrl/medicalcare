<?php

namespace App\Enums;

enum ProductStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case OutOfStock = 'out_of_stock';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Inactive => 'Inactive',
            self::OutOfStock => 'Out of Stock',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active => 'bg-success-subtle text-success-emphasis border border-success-subtle',
            self::Inactive => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
            self::OutOfStock => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
        };
    }
}
