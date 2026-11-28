<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Confirmed => 'Confirmed',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            self::Confirmed => 'bg-primary-subtle text-primary-emphasis border border-primary-subtle',
            self::Completed => 'bg-success-subtle text-success-emphasis border border-success-subtle',
            self::Cancelled => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
        };
    }
}
