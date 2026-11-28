<?php

namespace App\Enums;

enum PrescriptionStatus: string
{
    case NotRequired = 'not_required';
    case PendingVerification = 'pending_verification';
    case Verified = 'verified';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::NotRequired => 'Not Required',
            self::PendingVerification => 'Pending Verification',
            self::Verified => 'Verified',
            self::Rejected => 'Rejected',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::NotRequired => 'bg-light text-muted border',
            self::PendingVerification => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            self::Verified => 'bg-success-subtle text-success-emphasis border border-success-subtle',
            self::Rejected => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
        };
    }
}
