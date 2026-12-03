<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ContactMessage;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\Facility;
use App\Models\GalleryItem;
use App\Models\Service;
use App\Models\Specialization;
use App\Models\Testimonial;
use App\Models\User;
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

    public function test_all_crud_only_admin_panel_sections_load_successfully(): void
    {
        $adminRoutes = [
            route('admin.dashboard'),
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
            route('admin.messages.index'),
            route('admin.profile'),
        ];

        foreach ($adminRoutes as $url) {
            $this->get($url)->assertOk();
        }

        // Verify header bar includes Logout button
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('btn-outline-danger')
            ->assertSee('Logout');
    }

    public function test_removed_cms_settings_and_seo_editor_routes_return_not_found(): void
    {
        $removedAdminPaths = [
            '/admin/clinic-info',
            '/admin/homepage',
            '/admin/about',
            '/admin/contact-info',
            '/admin/settings',
            '/admin/seo',
        ];

        foreach ($removedAdminPaths as $path) {
            $this->get($path)->assertNotFound();
        }
    }

    public function test_admin_crud_records_automatically_appear_on_public_pages_and_can_be_managed(): void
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

        // Doctor CRUD + Photo Upload + Visibility Toggle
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

        // Contact Inquiries management (update status + delete)
        $inquiry = ContactMessage::query()->create([
            'name' => 'Anil Verma',
            'email' => 'anil@example.com',
            'phone' => '+91 98111 00001',
            'subject' => 'Dental Timings',
            'message' => 'Do you offer Saturday dental scaling?',
            'status' => 'unread',
        ]);

        $this->patch(route('admin.messages.update', $inquiry), [
            'status' => 'replied',
            'admin_reply' => 'Yes, we are open Saturdays 9 AM to 6 PM.',
        ])->assertRedirect();

        $this->assertDatabaseHas('contact_messages', [
            'id' => $inquiry->id,
            'status' => 'replied',
        ]);

        $this->delete(route('admin.messages.destroy', $inquiry))->assertRedirect();
        $this->assertDatabaseMissing('contact_messages', ['id' => $inquiry->id]);

        // Admin Profile Update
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

        // Cleanup deletions
        $this->delete(route('admin.testimonials.destroy', $testimonial))->assertRedirect();
        $this->delete(route('admin.gallery.destroy', $galleryItem))->assertRedirect();
        $this->delete(route('admin.facilities.destroy', $facility))->assertRedirect();
        $this->delete(route('admin.services.destroy', $service))->assertRedirect();
        $this->delete(route('admin.doctors.destroy', $doctor))->assertRedirect();
        $this->delete(route('admin.specializations.destroy', $spec))->assertRedirect();
        $this->delete(route('admin.departments.destroy', $department))->assertRedirect();
    }
}
