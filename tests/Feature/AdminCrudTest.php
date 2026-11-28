<?php

namespace Tests\Feature;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Doctor;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_perform_doctor_and_product_crud(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@medicareclinic.com')->firstOrFail();
        $category = Category::query()->firstOrFail();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        // Create Doctor
        $this->actingAs($admin)->post(route('admin.doctors.store'), [
            'name' => 'Dr. Elena Fernandes',
            'qualification' => 'MBBS, MD (Pulmonology)',
            'specialization' => 'Pulmonology',
            'experience_years' => 11,
            'consultation_fee' => 950,
            'available_days' => ['Monday', 'Wednesday', 'Friday'],
            'available_time' => '10:00 AM - 02:00 PM',
            'schedule_start' => '10:00',
            'schedule_end' => '14:00',
            'slot_duration_minutes' => 30,
            'description' => 'Respiratory specialist.',
            'is_active' => 1,
        ])->assertRedirect(route('admin.doctors.index'));

        $doctor = Doctor::query()->where('name', 'Dr. Elena Fernandes')->firstOrFail();
        $this->assertSame(3, $doctor->schedules()->count());

        // Update Doctor
        $this->actingAs($admin)->put(route('admin.doctors.update', $doctor), [
            'name' => 'Dr. Elena Fernandes',
            'qualification' => 'MBBS, MD, FCCP',
            'specialization' => 'Pulmonology',
            'experience_years' => 12,
            'consultation_fee' => 1100,
            'available_days' => ['Monday', 'Friday'],
            'available_time' => '10:00 AM - 02:00 PM',
            'schedule_start' => '10:00',
            'schedule_end' => '14:00',
            'slot_duration_minutes' => 30,
            'is_active' => 1,
        ])->assertRedirect(route('admin.doctors.index'));

        $this->assertSame(12, $doctor->fresh()->experience_years);

        // Create Product
        $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Digital Infrared Thermometer',
            'sku' => 'MC-TEST-9901',
            'description' => 'Non-contact clinical thermometer.',
            'price' => 1500,
            'discount_price' => 1199,
            'stock_quantity' => 25,
            'status' => ProductStatus::Active->value,
            'requires_prescription' => 0,
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::query()->where('sku', 'MC-TEST-9901')->firstOrFail();
        $this->assertSame(1199.00, $product->effective_price);

        // Update Product
        $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'category_id' => $category->id,
            'name' => 'Digital Infrared Thermometer Pro',
            'sku' => 'MC-TEST-9901',
            'description' => 'Updated clinical thermometer.',
            'price' => 1600,
            'discount_price' => 1299,
            'stock_quantity' => 30,
            'status' => ProductStatus::Active->value,
        ])->assertRedirect(route('admin.products.index'));

        $this->assertSame(30, $product->fresh()->stock_quantity);

        // Delete Doctor & Product
        $this->actingAs($admin)->delete(route('admin.doctors.destroy', $doctor))->assertRedirect();
        $this->actingAs($admin)->delete(route('admin.products.destroy', $product))->assertRedirect();

        $this->assertDatabaseMissing('doctors', ['id' => $doctor->id]);
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_all_admin_modules_render_and_update_cleanly(): void
    {
        $this->seed();
        $admin = User::query()->where('email', 'admin@medicareclinic.com')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.doctors.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.doctors.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.patients.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.appointments.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.services.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.services.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.products.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.products.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.categories.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.payments.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.testimonials.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.messages.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.settings.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.profile'))->assertOk();

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'settings' => [
                'clinic_name' => 'Medicare Clinic & Pharmacy',
                'hero_headline' => 'Your Health, Our Priority.',
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('website_settings', [
            'key' => 'clinic_name',
            'value' => 'Medicare Clinic & Pharmacy',
        ]);
    }
}
