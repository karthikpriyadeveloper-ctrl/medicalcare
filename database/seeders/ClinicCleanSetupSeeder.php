<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Support\WebsiteSettingsDefaults;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Clean production setup seeder: initializes ONLY the single Clinic Admin account
 * and baseline website settings.
 */
class ClinicCleanSetupSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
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

        foreach (WebsiteSettingsDefaults::definitions() as $setting) {
            WebsiteSetting::query()->firstOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }

        WebsiteSetting::clearCache();
    }
}
