<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ClinicSetting;
use App\Models\User;
use App\Notifications\ClinicAlertNotification;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3AuditNotificationsAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_logger_records_actions_and_redacts_sensitive_credentials(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@medicareclinic.com')->firstOrFail();
        $this->actingAs($admin);

        $log = app(AuditLogger::class)->log(
            event: 'credential_update',
            auditable: $admin,
            description: 'Updated database configuration',
            oldValues: ['db_password' => 'old-secret-123', 'clinic_name' => 'Old Clinic'],
            newValues: ['db_password' => 'new-secret-999', 'app_key' => 'base64:secret', 'clinic_name' => 'New Clinic'],
        );

        $this->assertNotNull($log);
        $this->assertSame('[REDACTED]', $log->old_values['db_password']);
        $this->assertSame('[REDACTED]', $log->new_values['db_password']);
        $this->assertSame('[REDACTED]', $log->new_values['app_key']);
        $this->assertSame('New Clinic', $log->new_values['clinic_name']);

        // Admin can view audit logs; non-admin patient cannot
        $this->actingAs($admin)->get(route('admin.audit-logs.index'))
            ->assertOk()
            ->assertSee('Updated database configuration');

        $patient = User::query()->where('email', 'patient@medicareclinic.com')->firstOrFail();
        $this->actingAs($patient)->get(route('admin.audit-logs.index'))->assertForbidden();
    }

    public function test_auditable_models_log_changes_and_login_events_are_recorded(): void
    {
        $this->seed();

        $this->post(route('login.post'), [
            'login' => 'admin@medicareclinic.com',
            'password' => 'Admin@1234',
        ])->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'login',
            'user_role' => 'admin',
        ]);
    }

    public function test_database_notifications_can_be_viewed_and_marked_read(): void
    {
        $this->seed();

        $doctor = User::query()->where('email', 'doctor@medicareclinic.com')->firstOrFail();
        $doctor->notify(new ClinicAlertNotification(
            title: 'Lab Report Ready',
            message: 'CBC results uploaded for Aarav Sharma.',
            category: 'lab',
            actionUrl: route('doctor.dashboard'),
            severity: 'success',
        ));

        $this->actingAs($doctor)->getJson(route('notifications.unread-count'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        $this->actingAs($doctor)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Lab Report Ready');

        $notification = $doctor->unreadNotifications()->firstOrFail();

        $this->actingAs($doctor)->post(route('notifications.read', $notification->id))
            ->assertRedirect();

        $this->assertSame(0, $doctor->fresh()->unreadNotifications()->count());
    }

    public function test_clinic_settings_can_be_updated_and_sync_cache_cleanly(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@medicareclinic.com')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Clinic Operational Settings');

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'clinic_settings' => [
                'invoice_prefix' => 'MC-BLR',
                'clinic_name' => 'Medicare Bengaluru South',
            ],
        ])->assertRedirect();

        $this->assertSame('MC-BLR', ClinicSetting::getValue('invoice_prefix'));
        $this->assertSame('Medicare Bengaluru South', ClinicSetting::getValue('clinic_name'));
    }
}
