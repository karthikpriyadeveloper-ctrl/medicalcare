<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Paid => 'Paid',
            self::Failed => 'Failed',
            self::Refunded => 'Refunded',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            self::Paid => 'bg-success-subtle text-success-emphasis border border-success-subtle',
            self::Failed => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
            self::Refunded => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
        };
    }
}
