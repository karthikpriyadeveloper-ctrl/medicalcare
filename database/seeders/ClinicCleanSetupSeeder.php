<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\ClinicSetting;
use App\Models\User;
use App\Models\WebsiteSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Clean production setup seeder: initializes ONLY the Admin account, RBAC roles/permissions,
 * and baseline clinic settings — with NO hardcoded/pre-populated doctors, nurses, medicines, or patients.
 * Run: php artisan db:seed --class=ClinicCleanSetupSeeder
 */
class ClinicCleanSetupSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        $admin = User::query()->updateOrCreate(
            ['email' => env('CLINIC_ADMIN_EMAIL', 'admin@medicareclinic.com')],
            [
                'name' => env('CLINIC_ADMIN_NAME', 'Clinic Administrator'),
                'phone' => env('CLINIC_ADMIN_PHONE', '+91 98100 10001'),
                'password' => Hash::make((string) env('CLINIC_ADMIN_PASSWORD', 'Admin@1234')),
                'role' => UserRole::Admin,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $admin->syncPrimaryRole(UserRole::Admin);

        $defaults = [
            ['key' => 'clinic_name', 'value' => 'Medicare Clinic', 'group' => 'identity', 'label' => 'Clinic Display Name', 'type' => 'text'],
            ['key' => 'currency_code', 'value' => 'INR', 'group' => 'billing', 'label' => 'Currency Code', 'type' => 'text'],
            ['key' => 'currency_symbol', 'value' => '₹', 'group' => 'billing', 'label' => 'Currency Symbol', 'type' => 'text'],
            ['key' => 'invoice_prefix', 'value' => 'INV', 'group' => 'billing', 'label' => 'Invoice Number Prefix', 'type' => 'text'],
            ['key' => 'tax_rate', 'value' => '5', 'group' => 'billing', 'label' => 'Default Tax / GST Rate (%)', 'type' => 'number'],
        ];

        foreach ($defaults as $setting) {
            ClinicSetting::query()->updateOrCreate(['key' => $setting['key']], $setting);
        }

        WebsiteSetting::query()->updateOrCreate(
            ['key' => 'clinic_name'],
            ['value' => 'Medicare Clinic', 'group' => 'general', 'label' => 'Clinic Name', 'type' => 'text']
        );

        WebsiteSetting::clearCache();
        ClinicSetting::clearCache();
    }
}
