<?php

use App\Enums\UserRole;
use App\Services\RbacService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the specializations lookup table and safely initialize missing baseline roles,
     * permissions, and settings without overwriting or deleting any existing live data.
     */
    public function up(): void
    {
        if (! Schema::hasTable('specializations')) {
            Schema::create('specializations', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 120)->unique();
                $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
                $table->string('description', 500)->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        $hasDepartments = Schema::hasTable('departments');
        $hasDoctors = Schema::hasTable('doctors');
        $hasRoles = Schema::hasTable('roles');
        $hasPermissions = Schema::hasTable('permissions');
        $hasRolePermission = Schema::hasTable('role_permission');
        $hasClinicSettings = Schema::hasTable('clinic_settings');
        $hasWebsiteSettings = Schema::hasTable('website_settings');

        DB::transaction(function () use (
            $hasDepartments,
            $hasDoctors,
            $hasRoles,
            $hasPermissions,
            $hasRolePermission,
            $hasClinicSettings,
            $hasWebsiteSettings
        ): void {
            $now = now();

            $this->backfillExistingSpecializations($now, $hasDepartments, $hasDoctors);
            $this->ensureAllSystemRolesAndPermissions($now, $hasRoles, $hasPermissions, $hasRolePermission);
            $this->ensureBaselineSettings($now, $hasClinicSettings, $hasWebsiteSettings);
        });
    }

    /**
     * Drop only the newly added specializations table; never remove live roles or settings.
     */
    public function down(): void
    {
        Schema::dropIfExists('specializations');
    }

    private function backfillExistingSpecializations(Carbon $now, bool $hasDepartments, bool $hasDoctors): void
    {
        $rows = [];

        if ($hasDepartments) {
            $departments = DB::table('departments')
                ->whereNotNull('specialization')
                ->select(['id', 'specialization'])
                ->get();

            foreach ($departments as $department) {
                $name = trim((string) $department->specialization);
                if ($name === '') {
                    continue;
                }

                $key = strtolower($name);
                if (! isset($rows[$key])) {
                    $rows[$key] = [
                        'name' => $name,
                        'department_id' => (int) $department->id,
                        'description' => null,
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        if ($hasDoctors) {
            $doctors = DB::table('doctors')
                ->whereNotNull('specialization')
                ->select(['specialization', 'department_id'])
                ->get();

            foreach ($doctors as $doctor) {
                $name = trim((string) $doctor->specialization);
                if ($name === '') {
                    continue;
                }

                $key = strtolower($name);
                if (! isset($rows[$key])) {
                    $rows[$key] = [
                        'name' => $name,
                        'department_id' => $doctor->department_id !== null ? (int) $doctor->department_id : null,
                        'description' => null,
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        if ($rows !== []) {
            DB::table('specializations')->insertOrIgnore(array_values($rows));
        }
    }

    private function ensureAllSystemRolesAndPermissions(
        Carbon $now,
        bool $hasRoles,
        bool $hasPermissions,
        bool $hasRolePermission
    ): void {
        if (! $hasRoles || ! $hasPermissions) {
            return;
        }

        $permissionRows = [];
        foreach (RbacService::permissionDefinitions() as $perm) {
            $permissionRows[] = [
                'name' => $perm['name'],
                'slug' => $perm['slug'],
                'module' => $perm['module'],
                'description' => $perm['description'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($permissionRows !== []) {
            DB::table('permissions')->insertOrIgnore($permissionRows);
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

        $existingRoleSlugs = DB::table('roles')->pluck('slug')->all();
        $existingRoleLookup = array_flip($existingRoleSlugs);

        $missingRoles = [];
        foreach (UserRole::cases() as $roleEnum) {
            if (isset($existingRoleLookup[$roleEnum->value])) {
                continue;
            }

            $missingRoles[] = [
                'name' => $roleEnum->label(),
                'slug' => $roleEnum->value,
                'description' => $roleDescriptions[$roleEnum->value] ?? null,
                'is_system' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($missingRoles !== []) {
            DB::table('roles')->insertOrIgnore($missingRoles);
        }

        if (! $hasRolePermission) {
            return;
        }

        $roleIdsBySlug = DB::table('roles')->pluck('id', 'slug')->all();
        $permissionIdsBySlug = DB::table('permissions')->pluck('id', 'slug')->all();
        $rolesWithAnyPermission = array_flip(
            DB::table('role_permission')->distinct()->pluck('role_id')->all()
        );

        $pivotRows = [];
        foreach (UserRole::cases() as $roleEnum) {
            $slug = $roleEnum->value;
            if (! isset($roleIdsBySlug[$slug])) {
                continue;
            }

            $roleId = (int) $roleIdsBySlug[$slug];
            // Only populate default permissions for roles that do not yet have any permissions configured
            if (isset($rolesWithAnyPermission[$roleId])) {
                continue;
            }

            foreach (RbacService::defaultPermissionsForRole($slug) as $permSlug) {
                if (! isset($permissionIdsBySlug[$permSlug])) {
                    continue;
                }

                $pivotRows[] = [
                    'role_id' => $roleId,
                    'permission_id' => (int) $permissionIdsBySlug[$permSlug],
                ];
            }
        }

        if ($pivotRows !== []) {
            DB::table('role_permission')->insertOrIgnore($pivotRows);
        }
    }

    private function ensureBaselineSettings(Carbon $now, bool $hasClinicSettings, bool $hasWebsiteSettings): void
    {
        if ($hasClinicSettings) {
            $clinicDefaults = [
                ['key' => 'clinic_name', 'value' => 'Medicare Clinic', 'group' => 'identity', 'label' => 'Clinic Display Name', 'type' => 'text', 'is_secret' => false],
                ['key' => 'clinic_phone', 'value' => '', 'group' => 'identity', 'label' => 'Clinic Phone', 'type' => 'text', 'is_secret' => false],
                ['key' => 'clinic_email', 'value' => '', 'group' => 'identity', 'label' => 'Clinic Email', 'type' => 'email', 'is_secret' => false],
                ['key' => 'clinic_address', 'value' => '', 'group' => 'identity', 'label' => 'Clinic Address', 'type' => 'textarea', 'is_secret' => false],
                ['key' => 'currency_code', 'value' => 'INR', 'group' => 'billing', 'label' => 'Currency Code', 'type' => 'text', 'is_secret' => false],
                ['key' => 'currency_symbol', 'value' => '₹', 'group' => 'billing', 'label' => 'Currency Symbol', 'type' => 'text', 'is_secret' => false],
                ['key' => 'invoice_prefix', 'value' => 'INV', 'group' => 'billing', 'label' => 'Invoice Number Prefix', 'type' => 'text', 'is_secret' => false],
                ['key' => 'tax_rate', 'value' => '5', 'group' => 'billing', 'label' => 'Default Tax / GST Rate (%)', 'type' => 'number', 'is_secret' => false],
            ];

            $rows = array_map(
                static fn (array $item): array => array_merge($item, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]),
                $clinicDefaults
            );

            DB::table('clinic_settings')->insertOrIgnore($rows);
        }

        if ($hasWebsiteSettings) {
            $websiteDefaults = [
                ['key' => 'clinic_name', 'value' => 'Medicare Clinic & Pharmacy', 'group' => 'general', 'label' => 'Clinic Name', 'type' => 'text'],
                ['key' => 'clinic_tagline', 'value' => 'Comprehensive Care & Trusted Pharmacy Under One Roof', 'group' => 'general', 'label' => 'Clinic Tagline', 'type' => 'text'],
                ['key' => 'hero_headline', 'value' => 'Your Health, Our Priority.', 'group' => 'homepage', 'label' => 'Hero Headline', 'type' => 'text'],
                ['key' => 'hero_subheadline', 'value' => 'Compassionate clinical care and trusted pharmacy services.', 'group' => 'homepage', 'label' => 'Hero Subheadline', 'type' => 'textarea'],
                ['key' => 'clinic_email', 'value' => '', 'group' => 'contact', 'label' => 'Public Contact Email', 'type' => 'email'],
                ['key' => 'clinic_phone', 'value' => '', 'group' => 'contact', 'label' => 'Public Contact Phone', 'type' => 'text'],
                ['key' => 'emergency_phone', 'value' => '', 'group' => 'contact', 'label' => '24/7 Emergency Helpline', 'type' => 'text'],
                ['key' => 'clinic_address', 'value' => '', 'group' => 'contact', 'label' => 'Public Clinic Address', 'type' => 'textarea'],
                ['key' => 'clinic_hours', 'value' => 'Mon - Sat: 08:00 AM - 09:00 PM', 'group' => 'contact', 'label' => 'Clinic Operating Hours', 'type' => 'text'],
                ['key' => 'shipping_fee', 'value' => '50.00', 'group' => 'commerce', 'label' => 'Standard Shipping Fee (INR)', 'type' => 'number'],
                ['key' => 'free_shipping_threshold', 'value' => '1500.00', 'group' => 'commerce', 'label' => 'Free Shipping Above (INR)', 'type' => 'number'],
                ['key' => 'tax_rate', 'value' => '5', 'group' => 'commerce', 'label' => 'Storefront GST / Tax Rate (%)', 'type' => 'number'],
            ];

            $rows = array_map(
                static fn (array $item): array => array_merge($item, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]),
                $websiteDefaults
            );

            DB::table('website_settings')->insertOrIgnore($rows);
        }
    }
};
