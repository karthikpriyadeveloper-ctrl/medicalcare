<?php

namespace App\Console\Commands;

use App\Models\ClinicInstance;
use App\Services\ClinicBackupService;
use Illuminate\Console\Command;

class ClinicBackupCommand extends Command
{
    protected $signature = 'clinic:backup {--code= : Clinic instance code to back up} {--notes= : Optional backup note}';

    protected $description = 'Create an encrypted-ready clinic backup snapshot and enforce retention policy';

    public function handle(ClinicBackupService $backupService): int
    {
        $code = $this->option('code');
        $notes = $this->option('notes') ?: 'CLI scheduled backup';

        $instance = is_string($code) && $code !== ''
            ? ClinicInstance::query()->where('code', $code)->first()
            : null;

        $backup = $backupService->createBackup($instance, null, $notes);

        $this->info("Backup created: {$backup->file_path} ({$backup->formattedSize()}, SHA-256: {$backup->checksum_sha256})");

        return self::SUCCESS;
    }
}
