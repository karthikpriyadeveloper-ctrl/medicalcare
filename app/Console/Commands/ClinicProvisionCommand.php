<?php

namespace App\Console\Commands;

use App\Services\ClinicProvisioningService;
use Illuminate\Console\Command;

class ClinicProvisionCommand extends Command
{
    protected $signature = 'clinic:provision {code : Unique clinic code} {name : Display name} {domain : Subdomain or custom domain} {admin_email : Clinic admin email}';

    protected $description = 'Provision a new isolated clinic instance (.env, storage tree, Nginx config)';

    public function handle(ClinicProvisioningService $provisioningService): int
    {
        $instance = $provisioningService->provision([
            'code' => (string) $this->argument('code'),
            'name' => (string) $this->argument('name'),
            'domain' => (string) $this->argument('domain'),
            'admin_email' => (string) $this->argument('admin_email'),
        ]);

        $this->info("Provisioned clinic {$instance->code} at {$instance->domain}");
        $this->line("Env file: {$instance->env_path}");
        $this->line("Nginx config: {$instance->nginx_config_path}");

        return self::SUCCESS;
    }
}
