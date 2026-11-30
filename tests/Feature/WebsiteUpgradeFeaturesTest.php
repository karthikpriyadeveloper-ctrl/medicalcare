<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ClinicSetting;
use App\Models\Doctor;
use App\Models\MediaAsset;
use App\Models\Nurse;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Services\ThemeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class WebsiteUpgradeFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_redesigned_homepage_renders_all_required_sections_and_nurses(): void
    {
        $this->seed();

        $nurse = Nurse::query()->active()->first();

        $response = $this->get(route('home'))->assertOk();
        $response
            ->assertSee('Your Health, Our Priority.')
            ->assertSee('About Our Clinic')
            ->assertSee('Treatments &amp; Services', false)
            ->assertSee('Clinic Facilities')
            ->assertSee('Doctors &amp; Nursing Care Team', false)
            ->assertSee('Easy Appointment Booking')
            ->assertSee('Patient Benefits')
            ->assertSee('data-mc-theme-switcher', false)
            ->assertSee('--mc-primary:', false);

        if ($nurse) {
            $response->assertSee($nurse->name);
        }
    }

    public function test_doctor_profile_image_persists_in_database_media_and_serves_with_caching(): void
    {
        $admin = User::query()->where('email', 'admin@medicare.com')->firstOrFail();

        $photo = UploadedFile::fake()->image('dr-portrait.jpg', 500, 500);

        $this->actingAs($admin)
            ->post(route('admin.doctors.store'), [
                'name' => 'Dr. Kavitha Raman',
                'qualification' => 'MBBS, MD (General Medicine)',
                'specialization' => 'General Medicine',
                'experience_years' => 11,
                'consultation_fee' => 500,
                'available_days' => ['Monday', 'Wednesday', 'Friday'],
                'available_time' => '09:00 AM - 05:00 PM',
                'schedule_start' => '09:00',
                'schedule_end' => '17:00',
                'slot_duration_minutes' => 30,
                'profile_image' => $photo,
                'is_active' => '1',
                'is_featured' => '1',
            ])
            ->assertRedirect(route('admin.doctors.index'));

        $doctor = Doctor::query()->where('name', 'Dr. Kavitha Raman')->firstOrFail();
        $this->assertNotNull($doctor->profile_image);
        $this->assertStringStartsWith('media/', $doctor->profile_image);

        $uuid = substr($doctor->profile_image, 6);
        $this->assertDatabaseHas('media_assets', [
            'uuid' => $uuid,
            'directory' => 'doctors',
        ]);

        $this->assertSame(route('media.show', ['uuid' => $uuid]), $doctor->image_url);

        $mediaResponse = $this->get($doctor->image_url);
        $mediaResponse->assertOk();
        $this->assertStringStartsWith('image/', (string) $mediaResponse->headers->get('Content-Type'));
        $etag = $mediaResponse->headers->get('ETag');
        $this->assertNotEmpty($etag);

        // Conditional GET returns 304 Not Modified
        $this->withHeaders(['If-None-Match' => $etag])
            ->get($doctor->image_url)
            ->assertStatus(304);

        // Replacing doctor image cleans up the previous media_assets row
        $newPhoto = UploadedFile::fake()->image('dr-portrait-2.png', 400, 400);
        $this->actingAs($admin)
            ->put(route('admin.doctors.update', $doctor), [
                'name' => 'Dr. Kavitha Raman',
                'qualification' => 'MBBS, MD (General Medicine)',
                'specialization' => 'General Medicine',
                'experience_years' => 11,
                'consultation_fee' => 500,
                'available_days' => ['Monday', 'Wednesday', 'Friday'],
                'available_time' => '09:00 AM - 05:00 PM',
                'schedule_start' => '09:00',
                'schedule_end' => '17:00',
                'slot_duration_minutes' => 30,
                'profile_image' => $newPhoto,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.doctors.index'));

        $doctor->refresh();
        $this->assertDatabaseMissing('media_assets', ['uuid' => $uuid]);
        $this->assertSame(1, MediaAsset::query()->where('directory', 'doctors')->count());
    }

    public function test_missing_legacy_storage_doctor_image_gracefully_falls_back_to_placeholder(): void
    {
        $doctor = Doctor::query()->create([
            'name' => 'Dr. Legacy Image',
            'slug' => 'dr-legacy-image',
            'profile_image' => 'doctors/wiped-after-redeploy.jpg',
            'qualification' => 'MBBS',
            'specialization' => 'General Medicine',
            'experience_years' => 5,
            'consultation_fee' => 400,
            'available_days' => ['Monday'],
            'available_time' => '09:00 AM - 01:00 PM',
            'is_active' => true,
        ]);

        $this->assertSame(asset('images/doctor-placeholder.svg'), $doctor->image_url);
    }

    public function test_admin_can_customize_clinic_theme_colors_and_mode_with_persistence(): void
    {
        $admin = User::query()->where('email', 'admin@medicare.com')->firstOrFail();

        // Settings screen renders all 19 color swatches, presets, mode options & live preview
        $settingsPage = $this->actingAs($admin)->get(route('admin.settings.index'))->assertOk();
        $settingsPage
            ->assertSee('Theme Customization')
            ->assertSee('Live Theme Preview')
            ->assertDontSee('name="settings[theme_primary_color]"', false)
            ->assertDontSee('name="clinic_settings[theme_primary_color]"', false);

        foreach (ThemeService::colorSwatches() as $swatch) {
            $settingsPage->assertSee($swatch['name']);
        }

        // Update clinic theme settings
        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                'theme_primary_color' => '#10b981',
                'theme_secondary_color' => '#7c3aed',
                'theme_preset' => 'custom',
                'theme_mode' => 'dark',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('#10b981', ClinicSetting::getValue('theme_primary_color'));
        $this->assertSame('#7c3aed', ClinicSetting::getValue('theme_secondary_color'));
        $this->assertSame('dark', ClinicSetting::getValue('theme_mode'));
        $this->assertSame('#10b981', WebsiteSetting::getValue('theme_primary_color'));

        // Simulate cache clear / app restart and verify persistence across public site
        ClinicSetting::clearCache();
        WebsiteSetting::clearCache();
        auth()->logout();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('--mc-primary: #10b981;', false)
            ->assertSee('--mc-secondary: #7c3aed;', false);

        // Authenticated user theme preference persists in DB across requests
        $patient = User::factory()->create(['role' => UserRole::Patient]);
        $this->actingAs($patient)
            ->postJson(route('theme.preference.update'), ['mode' => 'light'])
            ->assertOk()
            ->assertJson(['ok' => true, 'mode' => 'light', 'effective_mode' => 'light']);

        $this->assertSame('light', $patient->fresh()->theme_preference);
    }

    public function test_invalid_theme_inputs_are_rejected(): void
    {
        $admin = User::query()->where('email', 'admin@medicare.com')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                'theme_primary_color' => 'not-a-hex',
                'theme_mode' => 'invalid_mode',
            ])
            ->assertSessionHasErrors(['theme_primary_color', 'theme_mode']);
    }

    public function test_password_visibility_toggle_renders_across_auth_and_profile_screens(): void
    {
        $admin = User::query()->where('email', 'admin@medicare.com')->firstOrFail();
        $patient = User::factory()->create(['role' => UserRole::Patient]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-mc-password-toggle', false)
            ->assertSee('aria-label="Show password"', false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('data-mc-password-toggle', false);

        $this->get(route('password.reset', ['token' => 'sample-token', 'email' => 'patient@example.com']))
            ->assertOk()
            ->assertSee('data-mc-password-toggle', false);

        $this->actingAs($patient)
            ->get(route('patient.profile'))
            ->assertOk()
            ->assertSee('data-mc-password-toggle', false);

        $this->actingAs($admin)
            ->get(route('admin.profile'))
            ->assertOk()
            ->assertSee('data-mc-password-toggle', false);

        $this->actingAs($admin)
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('data-mc-password-toggle', false);

        $this->actingAs($admin)
            ->get(route('admin.doctors.create'))
            ->assertOk()
            ->assertSee('data-mc-password-toggle', false);

        $this->actingAs($admin)
            ->get(route('admin.nurses.index'))
            ->assertOk()
            ->assertSee('data-mc-password-toggle', false);
    }
}
