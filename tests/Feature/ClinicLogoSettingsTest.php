<?php

namespace Tests\Feature;

use App\Models\ClinicSetting;
use App\Models\User;
use App\Models\WebsiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ClinicLogoSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_display_and_remove_clinic_logo_in_settings(): void
    {
        $admin = User::query()->where('email', 'admin@medicare.com')->firstOrFail();

        $logo = UploadedFile::fake()->image('clinic-brand.png', 320, 160);

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                'clinic_logo' => $logo,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $storedWebsiteLogo = WebsiteSetting::getValue('clinic_logo');
        $storedClinicLogo = ClinicSetting::getValue('clinic_logo');

        $this->assertNotNull($storedWebsiteLogo);
        $this->assertSame($storedWebsiteLogo, $storedClinicLogo);
        $this->assertStringStartsWith('data:image/', $storedWebsiteLogo);
        $this->assertLessThanOrEqual(55000, strlen($storedWebsiteLogo));

        // Logo renders across public site, admin console, role panel, and settings page (without raw text input leak)
        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee($storedWebsiteLogo, false)
            ->assertDontSee('name="settings[clinic_logo]"', false)
            ->assertDontSee('name="clinic_settings[clinic_logo]"', false);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee($storedWebsiteLogo, false);

        $this->actingAs($admin)
            ->get(route('reception.dashboard'))
            ->assertOk()
            ->assertSee($storedWebsiteLogo, false);

        auth()->logout();
        $this->get(route('home'))
            ->assertOk()
            ->assertSee($storedWebsiteLogo, false);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee($storedWebsiteLogo, false);

        // Admin can remove the logo and restore the default icon
        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                'remove_clinic_logo' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNull(WebsiteSetting::getValue('clinic_logo'));
        $this->assertNull(ClinicSetting::getValue('clinic_logo'));
    }

    public function test_non_image_or_svg_logo_upload_is_rejected(): void
    {
        $admin = User::query()->where('email', 'admin@medicare.com')->firstOrFail();

        $svgFile = UploadedFile::fake()->createWithContent(
            'malicious.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'
        );

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                'clinic_logo' => $svgFile,
            ])
            ->assertSessionHasErrors('clinic_logo');
    }
}
