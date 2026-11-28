<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Doctor = 'doctor';
    case Nurse = 'nurse';
    case Receptionist = 'receptionist';
    case Pharmacist = 'pharmacist';
    case Accountant = 'accountant';
    case LabTechnician = 'lab_technician';
    case Patient = 'patient';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Clinic Admin',
            self::Doctor => 'Doctor',
            self::Nurse => 'Nurse',
            self::Receptionist => 'Receptionist',
            self::Pharmacist => 'Pharmacist',
            self::Accountant => 'Accountant',
            self::LabTechnician => 'Lab Technician',
            self::Patient => 'Patient',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::SuperAdmin => 'bg-dark text-white',
            self::Admin => 'bg-primary-subtle text-primary-emphasis border border-primary-subtle',
            self::Doctor => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            self::Nurse => 'bg-success-subtle text-success-emphasis border border-success-subtle',
            self::Receptionist => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            self::Pharmacist => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
            self::Accountant => 'bg-primary text-white',
            self::LabTechnician => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
            self::Patient => 'bg-light text-dark border',
        };
    }

    /**
     * Roles assignable within an individual clinic instance.
     *
     * @return list<self>
     */
    public static function clinicStaffRoles(): array
    {
        return [
            self::Admin,
            self::Doctor,
            self::Nurse,
            self::Receptionist,
            self::Pharmacist,
            self::Accountant,
            self::LabTechnician,
        ];
    }

    public function isStaff(): bool
    {
        return $this !== self::Patient;
    }
}
