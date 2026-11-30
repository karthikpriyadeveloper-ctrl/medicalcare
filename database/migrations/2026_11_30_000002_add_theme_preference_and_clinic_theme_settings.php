<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'theme_preference')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('theme_preference', 20)->nullable()->after('is_active');
            });
        }

        $now = now();

        if (Schema::hasTable('clinic_settings')) {
            DB::table('clinic_settings')->insertOrIgnore([
                [
                    'key' => 'theme_primary_color',
                    'value' => '#0b63ce',
                    'group' => 'theme',
                    'label' => 'Primary Theme Color',
                    'type' => 'color',
                    'is_secret' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'key' => 'theme_secondary_color',
                    'value' => '#0ea5a4',
                    'group' => 'theme',
                    'label' => 'Secondary Theme Color',
                    'type' => 'color',
                    'is_secret' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'key' => 'theme_preset',
                    'value' => 'medicare_sky',
                    'group' => 'theme',
                    'label' => 'Theme Color Palette',
                    'type' => 'text',
                    'is_secret' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'key' => 'theme_mode',
                    'value' => 'light',
                    'group' => 'theme',
                    'label' => 'Default Appearance Mode',
                    'type' => 'text',
                    'is_secret' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }

        if (Schema::hasTable('website_settings')) {
            DB::table('website_settings')->insertOrIgnore([
                [
                    'key' => 'theme_primary_color',
                    'value' => '#0b63ce',
                    'group' => 'theme',
                    'label' => 'Primary Theme Color',
                    'type' => 'color',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'key' => 'theme_secondary_color',
                    'value' => '#0ea5a4',
                    'group' => 'theme',
                    'label' => 'Secondary Theme Color',
                    'type' => 'color',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'key' => 'theme_preset',
                    'value' => 'medicare_sky',
                    'group' => 'theme',
                    'label' => 'Theme Color Palette',
                    'type' => 'text',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'key' => 'theme_mode',
                    'value' => 'light',
                    'group' => 'theme',
                    'label' => 'Default Appearance Mode',
                    'type' => 'text',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'theme_preference')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('theme_preference');
            });
        }
    }
};
