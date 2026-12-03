<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\Facility;
use App\Models\GalleryItem;
use App\Models\Service;
use App\Models\Specialization;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\WebsiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminContentManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::query()->create([
            'name' => 'Clinic Admin',
            'email' => 'admin@testclinic.com',
            'password' => Hash::make('Admin@1234'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin);
    }

    public function test_all_centralized_admin_panel_sections_load_successfully(): void
    {
        $adminRoutes = [
            route('admin.dashboard'),
            route('admin.clinic-info.edit'),
            route('admin.homepage.edit'),
            route('admin.about.edit'),
            route('admin.doctors.index'),
            route('admin.doctors.create'),
            route('admin.departments.index'),
            route('admin.specializations.index'),
            route('admin.services.index'),
            route('admin.services.create'),
            route('admin.facilities.index'),
            route('admin.facilities.create'),
            route('admin.gallery.index'),
            route('admin.testimonials.index'),
            route('admin.appointments.index'),
            route('admin.contact-info.edit'),
            route('admin.messages.index'),
            route('admin.settings.index'),
            route('admin.seo.edit'),
            route('admin.profile'),
        ];

        foreach ($adminRoutes as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_admin_settings_updates_appear_automatically_on_public_pages(): void
    {
        // Clinic Information + Logo Upload
        $logo = UploadedFile::fake()->image('clinic-logo.png', 200, 200);
        $this->put(route('admin.clinic-info.update'), [
            'clinic_name' => 'Sunrise Family Clinic',
            'clinic_tagline' => 'Compassionate Care Daily',
            'clinic_established_year' => '2012',
            'clinic_registration_no' => 'REG-2026-SUN',
            'clinic_footer_about' => 'Modern neighborhood healthcare.',
            'currency_symbol' => '₹',
            'clinic_logo' => $logo,
        ])->assertRedirect();

        $logoPath = WebsiteSetting::getValue('clinic_logo');
        $this->assertNotEmpty($logoPath);
        $this->assertStringStartsWith('media/', (string) $logoPath);
        $this->get('/'.$logoPath)->assertOk();

        // Home Page Management
        $this->put(route('admin.homepage.update'), [
            'home_hero_badge' => '24/7 Clinical Excellence',
            'hero_headline' => 'Modern Care For Your Whole Family',
            'hero_subheadline' => 'Experienced doctors and comfortable clinical care.',
            'home_hero_cta_text' => 'Book Consultation',
            'home_hero_secondary_cta_text' => 'Our Team',
            'home_show_departments' => '1',
            'home_show_services' => '1',
            'home_show_doctors' => '1',
            'home_show_facilities' => '1',
            'home_show_gallery' => '1',
            'home_show_testimonials' => '1',
            'home_hero_image' => UploadedFile::fake()->image('hero.jpg', 1200, 700),
        ])->assertRedirect();

        // About Us Management
        $this->put(route('admin.about.update'), [
            'about_page_title' => 'About Sunrise Family Clinic',
            'about_page_subtitle' => 'Serving families since 2012.',
            'about_heading' => 'Patient Safety Comes First',
            'about_story' => 'Our doctors deliver evidence-based family care.',
            'about_mission' => 'Accessible ethical medicine.',
            'about_vision' => 'Healthy community every day.',
            'about_image' => UploadedFile::fake()->image('about.png', 800, 600),
        ])->assertRedirect();

        // Contact Information
        $this->put(route('admin.contact-info.update'), [
            'clinic_email' => 'hello@sunriseclinic.com',
            'clinic_phone' => '+91 80 5555 1111',
            'emergency_phone' => '+91 80 5555 9999',
            'clinic_address' => '99 Wellness Road, Bengaluru',
            'clinic_hours' => 'Mon - Sat: 09:00 AM - 08:00 PM',
            'google_maps_embed_url' => 'https://www.google.com/maps?q=Bengaluru&output=embed',
            'google_maps_link' => 'https://maps.google.com/?q=Bengaluru',
        ])->assertRedirect();

        // Website Settings (Privacy & Terms)
        $this->put(route('admin.settings.update'), [
            'theme_primary_color' => '#0284c7',
            'theme_secondary_color' => '#38bdf8',
            'theme_preset' => 'sky_breeze',
            'theme_mode' => 'light',
            'footer_copyright' => 'All clinical rights reserved.',
            'privacy_policy_content' => "## Patient Privacy\nYour data stays confidential at Sunrise Family Clinic.",
            'terms_conditions_content' => "## Clinic Terms\nOnline appointments are confirmed by phone.",
        ])->assertRedirect();

        // SEO Settings
        $this->put(route('admin.seo.update'), [
            'seo_site_title_suffix' => 'Sunrise Family Clinic',
            'seo_default_description' => 'Default Sunrise Clinic SEO description.',
            'seo_robots_index' => '1',
            'seo_home_title' => 'Sunrise Family Clinic | Best Care',
            'seo_home_description' => 'Custom SEO meta description for Sunrise Family Clinic home page.',
        ])->assertRedirect();

        // Verify Public Website automatically reflects every update
        $this->get('/')
            ->assertOk()
            ->assertSee('Sunrise Family Clinic')
            ->assertSee('Modern Care For Your Whole Family')
            ->assertSee('Sunrise Family Clinic | Best Care')
            ->assertSee('Custom SEO meta description for Sunrise Family Clinic home page.');

        $this->get('/about-us')
            ->assertOk()
            ->assertSee('Patient Safety Comes First')
            ->assertSee('Accessible ethical medicine.');

        $this->get('/contact-us')
            ->assertOk()
            ->assertSee('hello@sunriseclinic.com')
            ->assertSee('99 Wellness Road, Bengaluru');

        $this->get('/privacy-policy')
            ->assertOk()
            ->assertSee('Your data stays confidential at Sunrise Family Clinic.');

        $this->get('/terms-and-conditions')
            ->assertOk()
            ->assertSee('Online appointments are confirmed by phone.');
    }

    public function test_admin_crud_for_departments_specializations_doctors_services_facilities_gallery_and_testimonials(): void
    {
        // Department CRUD
        $this->post(route('admin.departments.store'), [
            'name' => 'Dental Care',
            'code' => 'DEN',
            'icon' => 'bi-emoji-smile',
            'description' => 'Preventive and restorative dental consultations.',
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect();

        $department = Department::query()->where('code', 'DEN')->firstOrFail();
        $this->get('/departments')->assertOk()->assertSee('Dental Care');

        // Specialization CRUD
        $this->post(route('admin.specializations.store'), [
            'name' => 'Orthodontics',
            'department_id' => $department->id,
            'description' => 'Smile alignment and braces care.',
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect();

        $spec = Specialization::query()->where('name', 'Orthodontics')->firstOrFail();
        $this->get('/specializations')->assertOk()->assertSee('Orthodontics');

        // Doctor CRUD + Photo Upload + Hide/Show Toggle
        $this->post(route('admin.doctors.store'), [
            'name' => 'Dr. Maya Menon',
            'department_id' => $department->id,
            'qualification' => 'BDS, MDS',
            'specialization' => 'Orthodontics',
            'experience_years' => 11,
            'consultation_fee' => 750,
            'consultation_info' => 'Dental checkup & orthodontic planning',
            'available_days' => ['Monday', 'Wednesday', 'Friday'],
            'available_time' => 'Mon, Wed, Fri · 10:00 AM - 05:00 PM',
            'description' => 'Experienced orthodontic specialist.',
            'sort_order' => 1,
            'is_active' => '1',
            'is_featured' => '1',
            'profile_image' => UploadedFile::fake()->image('doctor.jpg', 600, 600),
        ])->assertRedirect(route('admin.doctors.index'));

        $doctor = Doctor::query()->where('name', 'Dr. Maya Menon')->firstOrFail();
        $this->assertStringStartsWith('media/', (string) $doctor->profile_image);
        $this->get('/'.$doctor->profile_image)->assertOk();
        $this->get('/doctors')->assertOk()->assertSee('Dr. Maya Menon');

        // Hide doctor -> disappears from public Doctors page
        $this->patch(route('admin.doctors.toggle', $doctor))->assertRedirect();
        $this->get(route('admin.doctors.index'))->assertOk();
        $this->get('/doctors')->assertOk()->assertDontSee('Dr. Maya Menon');
        $this->patch(route('admin.doctors.toggle', $doctor))->assertRedirect();
        $this->get(route('admin.doctors.index'))->assertOk();
        $this->get('/doctors')->assertOk()->assertSee('Dr. Maya Menon');

        // Service CRUD
        $this->post(route('admin.services.store'), [
            'title' => 'Annual Dental Scaling',
            'department' => 'Dental Care',
            'short_description' => 'Gentle ultrasonic teeth cleaning.',
            'description' => 'Complete oral hygiene and gum wellness evaluation.',
            'price' => 1200,
            'duration' => '30 mins',
            'sort_order' => 1,
            'is_active' => '1',
            'image' => UploadedFile::fake()->image('service.jpg', 800, 500),
        ])->assertRedirect(route('admin.services.index'));

        $service = Service::query()->where('title', 'Annual Dental Scaling')->firstOrFail();
        $this->get('/services')->assertOk()->assertSee('Annual Dental Scaling');

        // Facility CRUD
        $this->post(route('admin.facilities.store'), [
            'title' => 'Digital Dental X-Ray Suite',
            'category' => 'Diagnostics',
            'short_description' => 'Low-radiation digital dental imaging.',
            'description' => 'Instant chairside dental radiographs.',
            'availability_info' => 'Mon - Sat: 09:00 AM - 07:00 PM',
            'sort_order' => 1,
            'is_active' => '1',
            'image' => UploadedFile::fake()->image('facility.jpg', 900, 600),
        ])->assertRedirect(route('admin.facilities.index'));

        $facility = Facility::query()->where('title', 'Digital Dental X-Ray Suite')->firstOrFail();
        $this->get('/facilities')->assertOk()->assertSee('Digital Dental X-Ray Suite');

        // Gallery CRUD + Media Persistence
        $this->post(route('admin.gallery.store'), [
            'title' => 'Dental Wing Reception',
            'category' => 'Clinic Interior',
            'caption' => 'Bright and hygienic patient reception.',
            'sort_order' => 1,
            'is_active' => '1',
            'image' => UploadedFile::fake()->image('gallery.jpg', 1400, 900),
        ])->assertRedirect();

        $galleryItem = GalleryItem::query()->where('title', 'Dental Wing Reception')->firstOrFail();
        $this->assertStringStartsWith('media/', $galleryItem->image);
        $this->get('/'.$galleryItem->image)->assertOk();
        $this->get('/gallery')->assertOk()->assertSee('Dental Wing Reception');

        // Testimonial CRUD
        $this->post(route('admin.testimonials.store'), [
            'patient_name' => 'Kavita Rao',
            'patient_title' => 'Dental Patient',
            'rating' => 5,
            'message' => 'Painless dental checkup and very warm staff!',
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect();

        $testimonial = Testimonial::query()->where('patient_name', 'Kavita Rao')->firstOrFail();
        $this->get('/testimonials')->assertOk()->assertSee('Kavita Rao');

        // Admin Profile & Password Update
        $this->put(route('admin.profile.update'), [
            'name' => 'Dr. Admin Chief',
            'email' => 'chief@testclinic.com',
            'phone' => '+91 98100 00009',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $this->admin->id,
            'name' => 'Dr. Admin Chief',
            'email' => 'chief@testclinic.com',
        ]);

        // Cleanup deletions work cleanly
        $this->delete(route('admin.testimonials.destroy', $testimonial))->assertRedirect();
        $this->delete(route('admin.gallery.destroy', $galleryItem))->assertRedirect();
        $this->delete(route('admin.facilities.destroy', $facility))->assertRedirect();
        $this->delete(route('admin.services.destroy', $service))->assertRedirect();
        $this->delete(route('admin.doctors.destroy', $doctor))->assertRedirect();
        $this->delete(route('admin.specializations.destroy', $spec))->assertRedirect();
        $this->delete(route('admin.departments.destroy', $department))->assertRedirect();
    }
}
