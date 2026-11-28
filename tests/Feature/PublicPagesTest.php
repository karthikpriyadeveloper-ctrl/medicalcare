<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Doctor;
use App\Models\Product;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_public_website_pages_render_successfully(): void
    {
        $this->seed();

        $doctor = Doctor::query()->firstOrFail();
        $service = Service::query()->firstOrFail();
        $product = Product::query()->firstOrFail();

        $this->get(route('home'))->assertOk()->assertSee('Your Health, Our Priority.');
        $this->get(route('about'))->assertOk()->assertSee('About Medicare Clinic');
        $this->get(route('doctors.index'))->assertOk()->assertSee($doctor->name);
        $this->get(route('doctors.show', $doctor->slug))->assertOk()->assertSee($doctor->qualification);
        $this->get(route('services.index'))->assertOk()->assertSee($service->title);
        $this->get(route('services.show', $service->slug))->assertOk()->assertSee($service->title);
        $this->get(route('appointments.create'))->assertOk()->assertSee('Appointment Booking Form');
        $this->get(route('shop.index'))->assertOk()->assertSee($product->name);
        $this->get(route('shop.show', $product->slug))->assertOk()->assertSee($product->sku);
        $this->get(route('cart.index'))->assertOk()->assertSee('Shopping Cart');
        $this->get(route('contact.index'))->assertOk()->assertSee('Send Us a Message');
        $this->get(route('faq'))->assertOk()->assertSee('Frequently Asked Questions');
        $this->get(route('privacy'))->assertOk()->assertSee('Privacy Policy');
        $this->get(route('terms'))->assertOk()->assertSee('Terms & Conditions');
    }

    public function test_contact_form_saves_message(): void
    {
        $response = $this->post(route('contact.store'), [
            'name' => 'Riya Sen',
            'email' => 'riya@example.com',
            'phone' => '+91 98111 22334',
            'subject' => 'Lab Test Inquiry',
            'message' => 'Do you offer fasting blood sugar tests on Saturday mornings?',
        ]);

        $response->assertRedirect(route('contact.index'));
        $this->assertDatabaseHas('contact_messages', [
            'email' => 'riya@example.com',
            'subject' => 'Lab Test Inquiry',
            'status' => 'unread',
        ]);
        $this->assertSame(1, ContactMessage::query()->count());
    }
}
