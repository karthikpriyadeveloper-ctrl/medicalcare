<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Cart;
use App\Models\Doctor;
use App\Models\Nurse;
use App\Models\PatientVisit;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PerformanceAndLoadingSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_loading_ui_and_assets_render_across_admin_panel_patient_and_public_layouts(): void
    {
        $admin = User::query()->where('email', 'admin@medicare.com')->firstOrFail();

        // Admin layout
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('id="mc-top-progress"', false)
            ->assertSee('id="mc-loading-overlay"', false)
            ->assertSee('medicare.css?v=4', false)
            ->assertSee('medicare.js?v=4', false);

        // Panel layout (Reception & Nurse)
        $this->actingAs($admin)->get(route('reception.dashboard'))
            ->assertOk()
            ->assertSee('id="mc-top-progress"', false)
            ->assertSee('id="mc-loading-overlay"', false);

        // Download links explicitly opt out of navigation overlay
        $this->actingAs($admin)->get(route('reports.index'))
            ->assertOk()
            ->assertSee('data-no-loader', false);

        // Public & Auth layout (also inherited by Patient Dashboard)
        auth()->logout();
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('id="mc-top-progress"', false)
            ->assertSee('id="mc-loading-overlay"', false);
    }

    public function test_admin_pages_do_not_query_or_create_shopping_carts_and_stay_within_query_budget(): void
    {
        $admin = User::query()->where('email', 'admin@medicare.com')->firstOrFail();

        $this->assertSame(0, Cart::query()->count());

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        // Admin pages must never create or query shopping carts
        $this->assertSame(0, Cart::query()->count());
        $cartQueries = array_filter($queries, static fn (array $q): bool => str_contains(strtolower($q['query']), 'carts'));
        $this->assertCount(0, $cartQueries);

        // Collapsed KPI query keeps Admin Dashboard under 12 total queries
        $this->assertLessThanOrEqual(12, count($queries));

        // Read-only cart count never inserts stray cart rows
        $this->assertSame(0, app(CartService::class)->getCartItemCount());
        $this->assertSame(0, Cart::query()->count());
    }

    public function test_rbac_permission_checks_are_memoized_per_request_for_non_admin_staff(): void
    {
        $pharmacist = User::factory()->create([
            'role' => UserRole::Pharmacist,
            'is_active' => true,
        ]);
        $pharmacist->syncPrimaryRole(UserRole::Pharmacist);

        // Warm schema memo first
        $pharmacist->hasPermission('pharmacy.view');
        $pharmacist->clearPermissionCache();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $permissionsToCheck = [
            'dashboard.view',
            'patients.view',
            'prescriptions.view',
            'prescriptions.dispense',
            'pharmacy.view',
            'pharmacy.manage',
            'invoices.view',
            'lab.manage',
            'users.manage',
            'clinics.manage',
        ];

        foreach ($permissionsToCheck as $slug) {
            $pharmacist->hasPermission($slug);
        }

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        // 10 permission checks should resolve in <= 3 queries total (pivot role lookup + permissions join), not 60+
        $this->assertLessThanOrEqual(3, count($queries));
        $this->assertTrue($pharmacist->hasPermission('pharmacy.manage'));
        $this->assertFalse($pharmacist->hasPermission('lab.manage'));
    }

    public function test_admin_queue_has_no_n_plus_one_nurse_queries_when_rendering_multiple_visits(): void
    {
        $admin = User::query()->where('email', 'admin@medicare.com')->firstOrFail();

        $doctor = Doctor::query()->create([
            'name' => 'Dr. Queue Perf',
            'slug' => 'dr-queue-perf',
            'qualification' => 'MBBS',
            'specialization' => 'General Medicine',
            'experience_years' => 8,
            'consultation_fee' => 400,
            'available_days' => ['Monday'],
            'available_time' => '09:00 AM - 05:00 PM',
            'is_active' => true,
        ]);

        $nurse = Nurse::query()->create([
            'name' => 'Sister Queue Perf',
            'phone' => '+91 98100 12121',
            'email' => 'sister.perf@medicare.test',
            'qualification' => 'B.Sc Nursing',
            'shift' => 'Morning',
            'experience_years' => 4,
            'is_active' => true,
        ]);

        $today = now()->toDateString();
        for ($i = 1; $i <= 5; $i++) {
            PatientVisit::query()->create([
                'visit_number' => "VIS-PERF-{$i}",
                'token_number' => $i,
                'visit_date' => $today,
                'doctor_id' => $doctor->id,
                'nurse_id' => $nurse->id,
                'patient_name' => "Perf Patient {$i}",
                'patient_phone' => "981001200{$i}",
                'visit_type' => 'walk_in',
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($admin)->get(route('admin.queue.index'))->assertOk();

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $nurseQueries = array_filter($queries, static fn (array $q): bool => str_contains(strtolower($q['query']), 'from "nurses"') || str_contains(strtolower($q['query']), 'from `nurses`'));
        $this->assertLessThanOrEqual(1, count($nurseQueries));
    }
}
