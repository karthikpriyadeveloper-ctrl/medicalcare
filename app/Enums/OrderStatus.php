<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Processing => 'Processing',
            self::Shipped => 'Shipped',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            self::Processing => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            self::Shipped => 'bg-primary-subtle text-primary-emphasis border border-primary-subtle',
            self::Delivered => 'bg-success-subtle text-success-emphasis border border-success-subtle',
            self::Cancelled => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
        };
    }
}
