<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Category;
use App\Models\Doctor;
use App\Models\Order;
use App\Models\Product;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\WebsiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrations_and_database_seeder_populate_expected_records(): void
    {
        $this->seed();

        $this->assertTrue(User::query()->where('email', 'admin@medicareclinic.com')->first()?->isAdmin() ?? false);
        $this->assertTrue(User::query()->where('email', 'patient@medicareclinic.com')->first()?->isPatient() ?? false);
        $this->assertSame(6, Doctor::query()->count());
        $this->assertSame(6, Service::query()->count());
        $this->assertSame(7, Category::query()->count());
        $this->assertGreaterThanOrEqual(15, Product::query()->count());
        $this->assertGreaterThanOrEqual(4, Testimonial::query()->count());
        $this->assertGreaterThanOrEqual(1, Appointment::query()->count());
        $this->assertGreaterThanOrEqual(1, Order::query()->count());
        $this->assertSame('Your Health, Our Priority.', WebsiteSetting::getValue('hero_headline'));
    }
}
