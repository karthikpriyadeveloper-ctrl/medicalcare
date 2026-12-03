<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicWebsitePagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_13_public_clinic_website_pages_load_successfully(): void
    {
        $routes = [
            '/',
            '/about-us',
            '/doctors',
            '/departments',
            '/specializations',
            '/services',
            '/facilities',
            '/testimonials',
            '/book-appointment',
            '/contact-us',
            '/privacy-policy',
            '/terms-and-conditions',
        ];

        foreach ($routes as $uri) {
            $response = $this->get($uri);
            $response->assertOk();
            $response->assertSee('<meta name="description"', false);
            $response->assertSee('Medicare Clinic');
        }

        // Public homepage hides admin panel/login links, Inside Our Clinic section, and omits fee & experience from doctor cards
        $this->get('/')
            ->assertOk()
            ->assertDontSee('Admin Panel')
            ->assertDontSee('Admin Login')
            ->assertDontSee('Inside Our Clinic')
            ->assertDontSee('Years Experience')
            ->assertDontSee('₹900');
    }

    public function test_doctor_department_and_service_detail_pages_work(): void
    {
        $this->get('/doctors/dr-ananya-rao')
            ->assertOk()
            ->assertSee('Dr. Ananya Rao')
            ->assertSee('Cardiology');

        $this->get('/departments/cardiology')
            ->assertOk()
            ->assertSee('Cardiology')
            ->assertSee('Dr. Ananya Rao');

        $this->get('/services/general-family-consultation')
            ->assertOk()
            ->assertSee('General Family Consultation');
    }

    public function test_contact_page_displays_google_maps_and_accepts_inquiries(): void
    {
        $this->get('/contact-us')
            ->assertOk()
            ->assertSee('https://www.google.com/maps?q=Indiranagar,+Bengaluru&amp;output=embed', false);

        $this->post('/contact-us', [
            'name' => 'Rohan Mehta',
            'email' => 'rohan@example.com',
            'phone' => '+91 98111 22334',
            'subject' => 'Clinic Timings Question',
            'message' => 'Are cardiology consultations available on Saturday mornings?',
        ])->assertRedirect(route('contact.index'));

        $this->assertDatabaseHas('contact_messages', [
            'email' => 'rohan@example.com',
            'subject' => 'Clinic Timings Question',
        ]);
    }

    public function test_removed_staff_patient_pharmacy_lab_billing_and_register_routes_do_not_exist(): void
    {
        $removedPaths = [
            '/register',
            '/doctor/dashboard',
            '/nurse/dashboard',
            '/reception/dashboard',
            '/patient/dashboard',
            '/pharmacy',
            '/pharmacy-desk/dashboard',
            '/cart',
            '/checkout',
            '/lab/dashboard',
            '/billing/dashboard',
            '/reports',
            '/central/clinics',
            '/clinic/patients',
            '/admin/nurses',
            '/admin/users',
            '/admin/roles',
            '/admin/rooms',
            '/admin/products',
            '/admin/orders',
            '/admin/visits',
            '/admin/queue',
            '/admin/clinic-info',
            '/admin/homepage',
            '/admin/about',
            '/admin/contact-info',
            '/admin/settings',
            '/admin/seo',
            '/admin/gallery',
            '/gallery',
        ];

        foreach ($removedPaths as $path) {
            $this->get($path)->assertNotFound();
        }
    }
}
