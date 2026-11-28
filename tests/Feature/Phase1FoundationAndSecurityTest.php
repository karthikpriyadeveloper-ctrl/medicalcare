<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WebsiteSetting;
use App\Services\ClinicVisitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class Phase1FoundationAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_applied_to_web_responses(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        config()->set('medicare.security.force_https', true);

        $httpsResponse = $this->get('/');
        $httpsResponse->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_login_rate_limiting_blocks_brute_force_and_clears_on_success(): void
    {
        $user = User::factory()->create([
            'email' => 'security@medicareclinic.com',
            'password' => 'Secret@1234',
            'is_active' => true,
        ]);

        config()->set('medicare.security.login_max_attempts', 3);

        for ($i = 0; $i < 3; $i++) {
            $this->post(route('login.post'), [
                'login' => $user->email,
                'password' => 'WrongPassword',
            ])->assertSessionHasErrors('login');
        }

        // 4th attempt should be throttled even with correct credentials
        $this->post(route('login.post'), [
            'login' => $user->email,
            'password' => 'Secret@1234',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();

        // Different user is not locked out and clears limiter on success
        $otherUser = User::factory()->create([
            'email' => 'other@medicareclinic.com',
            'password' => 'Secret@1234',
            'is_active' => true,
        ]);

        $this->post(route('login.post'), [
            'login' => $otherUser->email,
            'password' => 'Secret@1234',
        ])->assertRedirect(route('patient.dashboard'));

        $this->assertAuthenticatedAs($otherUser);
    }

    public function test_normalized_phone_is_indexed_and_used_for_user_lookup(): void
    {
        $user = User::factory()->create([
            'phone' => '+91 98765-43210',
        ]);

        $this->assertSame('9876543210', $user->normalized_phone);

        $found = app(ClinicVisitService::class)->findUserByPhone('098765 43210');

        $this->assertNotNull($found);
        $this->assertSame($user->id, $found->id);
    }

    public function test_website_settings_cache_is_scoped_by_clinic_code(): void
    {
        Cache::flush();

        config()->set('medicare.clinic_code', 'clinic_alpha');
        $alphaKey = WebsiteSetting::cacheKey();

        config()->set('medicare.clinic_code', 'clinic_beta');
        $betaKey = WebsiteSetting::cacheKey();

        $this->assertNotSame($alphaKey, $betaKey);
        $this->assertStringContainsString('clinic_alpha', $alphaKey);
        $this->assertStringContainsString('clinic_beta', $betaKey);
    }

    public function test_application_mode_middleware_enforces_central_vs_clinic_isolation(): void
    {
        Route::middleware(['web', 'app.mode:central'])->get('/_test-central-only', fn () => response('central-ok'));

        config()->set('medicare.mode', 'clinic');
        $this->get('/_test-central-only')->assertNotFound();

        config()->set('medicare.mode', 'central');
        $this->get('/_test-central-only')->assertOk()->assertSee('central-ok');
    }
}
