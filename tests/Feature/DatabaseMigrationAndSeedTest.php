<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\ClinicCleanSetupSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseMigrationAndSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_required_clinic_website_tables_and_columns_exist(): void
    {
        $this->assertTrue(Schema::hasTable('users'));
        $this->assertTrue(Schema::hasTable('doctors'));
        $this->assertTrue(Schema::hasTable('departments'));
        $this->assertTrue(Schema::hasTable('specializations'));
        $this->assertTrue(Schema::hasTable('services'));
        $this->assertTrue(Schema::hasTable('facilities'));
        $this->assertTrue(Schema::hasTable('gallery_items'));
        $this->assertTrue(Schema::hasTable('testimonials'));
        $this->assertTrue(Schema::hasTable('appointments'));
        $this->assertTrue(Schema::hasTable('contact_messages'));
        $this->assertTrue(Schema::hasTable('website_settings'));
        $this->assertTrue(Schema::hasTable('media_assets'));

        $this->assertTrue(Schema::hasColumns('doctors', ['consultation_info', 'sort_order', 'department_id']));
        $this->assertTrue(Schema::hasColumns('departments', ['slug', 'icon', 'image', 'sort_order']));
        $this->assertTrue(Schema::hasColumns('specializations', ['icon', 'image', 'sort_order']));
        $this->assertTrue(Schema::hasColumns('services', ['sort_order']));
        $this->assertTrue(Schema::hasColumns('testimonials', ['sort_order']));
        $this->assertTrue(Schema::hasColumns('appointments', ['preferred_time_label']));
    }

    public function test_initial_admin_migration_and_seeders_run_cleanly(): void
    {
        // Initial admin user created by migration 2026_11_29_000001
        $this->assertTrue(User::query()->where('email', 'admin@medicare.com')->where('role', UserRole::Admin->value)->exists());

        $this->seed(ClinicCleanSetupSeeder::class);
        $this->assertTrue(User::query()->where('email', 'admin@medicareclinic.com')->where('role', UserRole::Admin->value)->exists());

        $this->seed(DatabaseSeeder::class);
        $this->assertGreaterThanOrEqual(6, \App\Models\Doctor::query()->count());
        $this->assertGreaterThanOrEqual(6, \App\Models\Department::query()->count());
        $this->assertGreaterThanOrEqual(4, \App\Models\Facility::query()->count());
        $this->assertGreaterThanOrEqual(4, \App\Models\GalleryItem::query()->count());
    }
}
