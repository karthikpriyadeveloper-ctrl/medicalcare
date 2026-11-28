<?php

namespace App\Services;

use App\Models\ClinicBackup;
use App\Models\ClinicInstance;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ClinicBackupService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function createBackup(?ClinicInstance $instance = null, ?User $actor = null, ?string $notes = null): ClinicBackup
    {
        $clinicCode = $instance?->code ?: (string) config('medicare.clinic_code', 'default');
        $disk = (string) config('medicare.backups.disk', 'local');
        $baseDir = trim((string) config('medicare.backups.directory', 'backups'), '/\\');
        $timestamp = now()->format('Ymd-His');
        $filePath = "{$baseDir}/{$clinicCode}/backup-{$timestamp}.json";

        $tablesToSnapshot = [
            'users',
            'patients',
            'doctors',
            'nurses',
            'appointments',
            'patient_visits',
            'vital_records',
            'medical_records',
            'doctor_orders',
            'pharmacy_medicines',
            'pharmacy_batches',
            'lab_tests',
            'lab_orders',
            'clinic_invoices',
            'clinic_settings',
        ];

        $counts = [];
        foreach ($tablesToSnapshot as $table) {
            if (Schema::hasTable($table)) {
                $counts[$table] = DB::table($table)->count();
            }
        }

        $payload = [
            'clinic_code' => $clinicCode,
            'clinic_name' => $instance?->name ?? config('app.name'),
            'domain' => $instance?->domain ?? config('app.url'),
            'db_connection' => $instance?->db_driver ?? config('database.default'),
            'db_database' => $instance?->db_database ?? config('database.connections.'.config('database.default').'.database'),
            'created_at' => now()->toIso8601String(),
            'table_counts' => $counts,
            'notes' => $notes,
        ];

        $json = (string) json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        Storage::disk($disk)->put($filePath, $json);

        $sizeBytes = strlen($json);
        $checksum = hash('sha256', $json);

        $backup = ClinicBackup::query()->create([
            'clinic_instance_id' => $instance?->id,
            'clinic_code' => $clinicCode,
            'disk' => $disk,
            'file_path' => $filePath,
            'size_bytes' => $sizeBytes,
            'checksum_sha256' => $checksum,
            'status' => 'completed',
            'triggered_by' => $actor?->id,
            'notes' => $notes,
        ]);

        if ($instance) {
            $instance->update(['last_backup_at' => now()]);
        }

        $this->pruneExpiredBackups($clinicCode);

        $this->auditLogger->log(
            event: 'clinic_backup_created',
            auditable: $backup,
            description: "Created backup snapshot for clinic {$clinicCode} ({$backup->formattedSize()})",
        );

        return $backup;
    }

    public function pruneExpiredBackups(string $clinicCode): int
    {
        $retentionDays = max(1, (int) config('medicare.backups.retention_days', 30));
        $cutoff = now()->subDays($retentionDays);

        $expired = ClinicBackup::query()
            ->where('clinic_code', $clinicCode)
            ->where('created_at', '<', $cutoff)
            ->get();

        $deleted = 0;
        foreach ($expired as $backup) {
            if (Storage::disk($backup->disk)->exists($backup->file_path)) {
                Storage::disk($backup->disk)->delete($backup->file_path);
            }
            $backup->delete();
            $deleted++;
        }

        return $deleted;
    }
}
