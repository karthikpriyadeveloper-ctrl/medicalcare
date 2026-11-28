<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\ClinicBackup;
use App\Models\ClinicInstance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase9SuperAdminProvisioningAndBackupsTest extends TestCase
{
    use RefreshDatabase;

    private string $tempProvisionRoot;

    private string $tempNginxRoot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempProvisionRoot = storage_path('framework/testing/clinics_'.uniqid());
        $this->tempNginxRoot = storage_path('framework/testing/nginx_'.uniqid());

        config()->set('medicare.provisioning.instances_root', $this->tempProvisionRoot);
        config()->set('medicare.provisioning.nginx_sites_path', $this->tempNginxRoot);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tempProvisionRoot);
        File::deleteDirectory($this->tempNginxRoot);

        parent::tearDown();
    }

    public function test_super_admin_can_provision_isolated_clinic_trigger_backup_and_clinic_admin_is_blocked(): void
    {
        Storage::fake('local');
        $this->seed();

        $superAdmin = User::query()->create([
            'name' => 'Platform Super Admin',
            'email' => 'superadmin@medicareclinic.com',
            'phone' => '+91 98100 00000',
            'password' => Hash::make('Super@1234'),
            'role' => UserRole::SuperAdmin,
            'is_active' => true,
        ]);

        $clinicAdmin = User::query()->where('email', 'admin@medicareclinic.com')->firstOrFail();

        // In clinic mode, central control plane routes return 404
        config()->set('medicare.mode', 'clinic');
        $this->actingAs($superAdmin)->get(route('central.clinics.index'))->assertNotFound();

        // Switch to central mode
        config()->set('medicare.mode', 'central');

        // Clinic Admin still forbidden (lacks clinics.manage)
        $this->actingAs($clinicAdmin)->get(route('central.clinics.index'))->assertForbidden();

        // Super Admin can access control plane & provision isolated clinic
        $this->actingAs($superAdmin)->get(route('central.clinics.index'))->assertOk();

        $this->actingAs($superAdmin)->post(route('central.clinics.store'), [
            'code' => 'blr_whitefield',
            'name' => 'Medicare Whitefield',
            'domain' => 'whitefield.medicare.local',
            'admin_email' => 'admin@whitefield.medicare.local',
        ])->assertRedirect();

        $instance = ClinicInstance::query()->where('code', 'blr_whitefield')->firstOrFail();
        $this->assertSame('active', $instance->status);
        $this->assertTrue(File::exists((string) $instance->env_path));
        $this->assertTrue(File::exists((string) $instance->nginx_config_path));
        $this->assertStringContainsString('CLINIC_CODE=blr_whitefield', File::get((string) $instance->env_path));
        $this->assertStringContainsString('server_name whitefield.medicare.local;', File::get((string) $instance->nginx_config_path));

        // Credentials redacted in audit logs
        $audit = AuditLog::query()->where('event', 'clinic_provisioned')->latest('id')->firstOrFail();
        $this->assertSame('[REDACTED]', $audit->new_values['db_password']);
        $this->assertSame('[REDACTED]', $audit->new_values['app_key']);

        // View clinic detail (does not expose raw password)
        $this->actingAs($superAdmin)->get(route('central.clinics.show', $instance))
            ->assertOk()
            ->assertSee('Medicare Whitefield')
            ->assertDontSee((string) $instance->db_password);

        // Trigger on-demand backup
        $this->actingAs($superAdmin)->post(route('central.clinics.backup', $instance))->assertRedirect();

        $backup = ClinicBackup::query()->where('clinic_instance_id', $instance->id)->firstOrFail();
        Storage::disk('local')->assertExists($backup->file_path);
        $this->assertNotNull($backup->checksum_sha256);

        // Suspend and re-activate clinic
        $this->actingAs($superAdmin)->patch(route('central.clinics.status', $instance), [
            'status' => 'suspended',
        ])->assertRedirect();
        $this->assertSame('suspended', $instance->fresh()->status);

        // Artisan CLI backup command also succeeds
        $exitCode = Artisan::call('clinic:backup', ['--code' => 'blr_whitefield', '--notes' => 'Nightly CLI test']);
        $this->assertSame(0, $exitCode);
        $this->assertSame(2, ClinicBackup::query()->where('clinic_instance_id', $instance->id)->count());
    }
}
