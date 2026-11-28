<?php

namespace App\Enums;

enum VisitQueueStatus: string
{
    case Waiting = 'waiting';
    case SentToDoctor = 'sent_to_doctor';
    case InConsultation = 'in_consultation';
    case NurseAction = 'nurse_action';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'Registered',
            self::SentToDoctor => 'Waiting for Doctor',
            self::InConsultation => 'With Doctor',
            self::NurseAction => 'Ready for Nurse (Injection & Tablets)',
            self::Completed => 'Completed & Billed',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Waiting => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
            self::SentToDoctor => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            self::InConsultation => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            self::NurseAction => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
            self::Completed => 'bg-success-subtle text-success-emphasis border border-success-subtle',
            self::Cancelled => 'bg-dark-subtle text-dark-emphasis border border-dark-subtle',
        };
    }
}
