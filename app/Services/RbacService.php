<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class RbacService
{
    /**
     * Canonical list of permissions grouped by module.
     *
     * @return list<array{slug: string, name: string, module: string, description: string}>
     */
    public static function permissionDefinitions(): array
    {
        return [
            ['slug' => 'dashboard.view', 'name' => 'View Dashboard', 'module' => 'Dashboard', 'description' => 'Access role dashboard overview'],
            ['slug' => 'clinics.manage', 'name' => 'Manage Clinics & Instances', 'module' => 'Super Admin', 'description' => 'Create, provision, deploy, and monitor clinics'],

            ['slug' => 'users.view', 'name' => 'View Users & Staff', 'module' => 'Users & Roles', 'description' => 'List clinic users and staff profiles'],
            ['slug' => 'users.manage', 'name' => 'Manage Users & Staff', 'module' => 'Users & Roles', 'description' => 'Create, edit, activate, or deactivate clinic users'],
            ['slug' => 'roles.manage', 'name' => 'Manage Role Permissions', 'module' => 'Users & Roles', 'description' => 'Configure role-based permission assignments'],

            ['slug' => 'patients.view', 'name' => 'View Patients', 'module' => 'Patients', 'description' => 'View patient profiles and demographics'],
            ['slug' => 'patients.create', 'name' => 'Register Patients', 'module' => 'Patients', 'description' => 'Register new patients and walk-ins'],
            ['slug' => 'patients.update', 'name' => 'Update Patients', 'module' => 'Patients', 'description' => 'Edit patient demographics and status'],

            ['slug' => 'doctors.view', 'name' => 'View Doctors', 'module' => 'Doctors & Nurses', 'description' => 'View doctor directory and schedules'],
            ['slug' => 'doctors.manage', 'name' => 'Manage Doctors', 'module' => 'Doctors & Nurses', 'description' => 'Create, edit, and remove doctor profiles'],
            ['slug' => 'nurses.view', 'name' => 'View Nurses', 'module' => 'Doctors & Nurses', 'description' => 'View nurse directory and shifts'],
            ['slug' => 'nurses.manage', 'name' => 'Manage Nurses', 'module' => 'Doctors & Nurses', 'description' => 'Create, edit, and remove nurse profiles'],

            ['slug' => 'appointments.view', 'name' => 'View Appointments', 'module' => 'Appointments', 'description' => 'View clinic appointment schedules'],
            ['slug' => 'appointments.create', 'name' => 'Book Appointments', 'module' => 'Appointments', 'description' => 'Schedule and check in appointments'],
            ['slug' => 'appointments.manage', 'name' => 'Manage Appointments', 'module' => 'Appointments', 'description' => 'Confirm, cancel, and update appointment statuses'],

            ['slug' => 'visits.view', 'name' => 'View Visits & Queue', 'module' => 'Clinical Visits', 'description' => 'View outpatient queue and visit records'],
            ['slug' => 'visits.manage', 'name' => 'Manage Visits & Queue', 'module' => 'Clinical Visits', 'description' => 'Register walk-ins, consult, and complete visits'],

            ['slug' => 'vitals.view', 'name' => 'View Vital Signs', 'module' => 'Vital Signs', 'description' => 'View patient vital sign measurements'],
            ['slug' => 'vitals.record', 'name' => 'Record Vital Signs', 'module' => 'Vital Signs', 'description' => 'Record patient BP, temperature, weight, pulse, SpO2'],

            ['slug' => 'medical_records.view', 'name' => 'View Medical History', 'module' => 'Medical Records', 'description' => 'Read patient clinical history and attachments'],
            ['slug' => 'medical_records.manage', 'name' => 'Manage Medical History', 'module' => 'Medical Records', 'description' => 'Create/update clinical notes and upload private attachments'],

            ['slug' => 'doctor_orders.view', 'name' => 'View Doctor Orders', 'module' => 'Doctor Orders', 'description' => 'View clinical instructions, injection, and lab orders'],
            ['slug' => 'doctor_orders.create', 'name' => 'Create Doctor Orders', 'module' => 'Doctor Orders', 'description' => 'Issue treatment, injection, nursing, and lab orders'],
            ['slug' => 'doctor_orders.execute', 'name' => 'Execute Doctor Orders', 'module' => 'Doctor Orders', 'description' => 'Mark nursing/injection orders completed'],

            ['slug' => 'prescriptions.view', 'name' => 'View Prescriptions', 'module' => 'Prescriptions', 'description' => 'Read patient prescriptions'],
            ['slug' => 'prescriptions.create', 'name' => 'Write Prescriptions', 'module' => 'Prescriptions', 'description' => 'Prescribe medicines and dosages'],
            ['slug' => 'prescriptions.dispense', 'name' => 'Dispense Prescriptions', 'module' => 'Prescriptions', 'description' => 'Dispense prescribed medicines and verify pharmacy orders'],

            ['slug' => 'pharmacy.view', 'name' => 'View Pharmacy Inventory', 'module' => 'Pharmacy', 'description' => 'Browse medicines, batches, and stock levels'],
            ['slug' => 'pharmacy.manage', 'name' => 'Manage Pharmacy Inventory', 'module' => 'Pharmacy', 'description' => 'Add/edit medicines, restock batches, manage online pharmacy'],

            ['slug' => 'lab.view', 'name' => 'View Lab Orders & Results', 'module' => 'Laboratory', 'description' => 'View lab test orders and verified reports'],
            ['slug' => 'lab.order', 'name' => 'Order Lab Tests', 'module' => 'Laboratory', 'description' => 'Create lab test orders for patients'],
            ['slug' => 'lab.manage', 'name' => 'Manage Laboratory & Results', 'module' => 'Laboratory', 'description' => 'Manage lab test catalog, collect samples, enter & upload results'],

            ['slug' => 'invoices.view', 'name' => 'View Invoices', 'module' => 'Billing & Payments', 'description' => 'View clinic and pharmacy invoices'],
            ['slug' => 'invoices.create', 'name' => 'Create Invoices', 'module' => 'Billing & Payments', 'description' => 'Generate patient invoices'],
            ['slug' => 'invoices.manage', 'name' => 'Manage Invoices', 'module' => 'Billing & Payments', 'description' => 'Edit, apply discounts, cancel or void invoices'],

            ['slug' => 'payments.view', 'name' => 'View Payments', 'module' => 'Billing & Payments', 'description' => 'View payment receipts and transaction history'],
            ['slug' => 'payments.record', 'name' => 'Record Payments', 'module' => 'Billing & Payments', 'description' => 'Collect cash, UPI, card, or bank payments'],
            ['slug' => 'payments.refund', 'name' => 'Process Refunds', 'module' => 'Billing & Payments', 'description' => 'Issue payment refunds and adjustments'],

            ['slug' => 'reports.view', 'name' => 'View Reports & Analytics', 'module' => 'Reports', 'description' => 'Access financial, clinical, pharmacy, and lab reports'],
            ['slug' => 'reports.export', 'name' => 'Export Reports', 'module' => 'Reports', 'description' => 'Export report datasets to CSV/print'],

            ['slug' => 'notifications.view', 'name' => 'View Notifications', 'module' => 'System', 'description' => 'View and acknowledge system notifications'],
            ['slug' => 'audit_logs.view', 'name' => 'View Audit Logs', 'module' => 'System', 'description' => 'Inspect immutable security and PHI access audit trail'],
            ['slug' => 'settings.manage', 'name' => 'Manage Clinic Settings', 'module' => 'System', 'description' => 'Configure clinic branding, hours, tax, and operational settings'],
        ];
    }

    /**
     * Default permission slugs assigned to each system role.
     *
     * @return array<string, list<string>>
     */
    public static function rolePermissionMatrix(): array
    {
        $allPermissions = array_column(self::permissionDefinitions(), 'slug');
        $clinicAdminPermissions = array_values(array_diff($allPermissions, ['clinics.manage']));

        return [
            UserRole::SuperAdmin->value => $allPermissions,
            UserRole::Admin->value => $clinicAdminPermissions,
            UserRole::Doctor->value => [
                'dashboard.view',
                'patients.view',
                'doctors.view',
                'nurses.view',
                'appointments.view',
                'visits.view',
                'visits.manage',
                'vitals.view',
                'vitals.record',
                'medical_records.view',
                'medical_records.manage',
                'doctor_orders.view',
                'doctor_orders.create',
                'prescriptions.view',
                'prescriptions.create',
                'pharmacy.view',
                'lab.view',
                'lab.order',
                'notifications.view',
            ],
            UserRole::Nurse->value => [
                'dashboard.view',
                'patients.view',
                'patients.create',
                'doctors.view',
                'nurses.view',
                'appointments.view',
                'appointments.create',
                'visits.view',
                'visits.manage',
                'vitals.view',
                'vitals.record',
                'medical_records.view',
                'doctor_orders.view',
                'doctor_orders.execute',
                'prescriptions.view',
                'lab.view',
                'invoices.view',
                'payments.record',
                'notifications.view',
            ],
            UserRole::Receptionist->value => [
                'dashboard.view',
                'patients.view',
                'patients.create',
                'patients.update',
                'doctors.view',
                'nurses.view',
                'appointments.view',
                'appointments.create',
                'appointments.manage',
                'visits.view',
                'visits.manage',
                'invoices.view',
                'invoices.create',
                'payments.view',
                'payments.record',
                'notifications.view',
            ],
            UserRole::Pharmacist->value => [
                'dashboard.view',
                'patients.view',
                'prescriptions.view',
                'prescriptions.dispense',
                'pharmacy.view',
                'pharmacy.manage',
                'invoices.view',
                'invoices.create',
                'payments.view',
                'payments.record',
                'reports.view',
                'notifications.view',
            ],
            UserRole::Accountant->value => [
                'dashboard.view',
                'patients.view',
                'appointments.view',
                'visits.view',
                'invoices.view',
                'invoices.create',
                'invoices.manage',
                'payments.view',
                'payments.record',
                'payments.refund',
                'reports.view',
                'reports.export',
                'notifications.view',
            ],
            UserRole::LabTechnician->value => [
                'dashboard.view',
                'patients.view',
                'doctor_orders.view',
                'lab.view',
                'lab.manage',
                'notifications.view',
            ],
            UserRole::Patient->value => [
                'dashboard.view',
                'notifications.view',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function defaultPermissionsForRole(string $roleSlug): array
    {
        return self::rolePermissionMatrix()[$roleSlug] ?? [];
    }

    public function seedDefaultRolesAndPermissions(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions')) {
            return;
        }

        foreach (self::permissionDefinitions() as $perm) {
            Permission::query()->updateOrCreate(
                ['slug' => $perm['slug']],
                [
                    'name' => $perm['name'],
                    'module' => $perm['module'],
                    'description' => $perm['description'],
                ]
            );
        }

        $roleDescriptions = [
            UserRole::SuperAdmin->value => 'Central platform administrator managing all clinic instances.',
            UserRole::Admin->value => 'Full operational administrator for a single clinic instance.',
            UserRole::Doctor->value => 'Licensed physician managing consultations, diagnoses, orders, and prescriptions.',
            UserRole::Nurse->value => 'Clinical nurse handling vitals, triage, injections, and doctor orders.',
            UserRole::Receptionist->value => 'Front-desk coordinator handling patient intake, appointments, and reception billing.',
            UserRole::Pharmacist->value => 'Pharmacy specialist managing medicine stock, expiry, and prescription dispensing.',
            UserRole::Accountant->value => 'Financial officer managing invoices, payments, refunds, and revenue reports.',
            UserRole::LabTechnician->value => 'Diagnostics specialist managing lab orders, sample collection, and test reports.',
            UserRole::Patient->value => 'Registered clinic patient accessing personal medical records and bookings.',
        ];

        foreach (UserRole::cases() as $roleEnum) {
            $role = Role::query()->updateOrCreate(
                ['slug' => $roleEnum->value],
                [
                    'name' => $roleEnum->label(),
                    'description' => $roleDescriptions[$roleEnum->value] ?? null,
                    'is_system' => true,
                ]
            );

            $role->syncPermissionsBySlugs(self::defaultPermissionsForRole($roleEnum->value));
        }

        if (Schema::hasTable('user_role')) {
            $roleIdsBySlug = Role::query()->pluck('id', 'slug')->all();

            User::query()->select(['id', 'role'])->chunk(200, function ($users) use ($roleIdsBySlug): void {
                foreach ($users as $user) {
                    $slug = $user->role instanceof UserRole ? $user->role->value : (string) $user->role;
                    if (isset($roleIdsBySlug[$slug]) && ! $user->roles()->where('roles.id', $roleIdsBySlug[$slug])->exists()) {
                        $user->roles()->syncWithoutDetaching([$roleIdsBySlug[$slug]]);
                    }
                }
            });
        }
    }
}
