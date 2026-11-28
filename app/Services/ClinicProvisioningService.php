<?php

namespace App\Services;

use App\Models\ClinicInstance;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ClinicProvisioningService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Provision an isolated clinic instance with its own storage tree, .env, DB credentials, and Nginx config.
     *
     * @param  array<string, mixed>  $data
     */
    public function provision(array $data, ?User $actor = null): ClinicInstance
    {
        $code = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '_', trim((string) $data['code'])) ?: '');
        $code = trim((string) preg_replace('/_+/', '_', $code), '_');

        if ($code === '' || strlen($code) < 2) {
            throw new InvalidArgumentException('Clinic code must contain at least 2 alphanumeric characters.');
        }

        $instancesRoot = rtrim((string) config('medicare.provisioning.instances_root', storage_path('app/clinics')), '/\\');
        $nginxRoot = rtrim((string) config('medicare.provisioning.nginx_sites_path', storage_path('app/nginx-sites')), '/\\');
        $dbPrefix = (string) config('medicare.provisioning.db_prefix', 'medicare_clinic_');
        $dbDriver = (string) config('medicare.provisioning.driver', 'mysql');
        $dbHost = (string) config('medicare.provisioning.db_host', '127.0.0.1');
        $dbPort = (string) config('medicare.provisioning.db_port', '3306');
        $coreReleasePath = (string) config('medicare.provisioning.core_release_path', base_path());
        $phpFpmSocket = (string) config('medicare.provisioning.php_fpm_socket', 'unix:/run/php/php8.4-fpm.sock');
        $appEnv = (string) config('medicare.provisioning.default_app_env', 'production');

        $instanceDir = $instancesRoot.DIRECTORY_SEPARATOR.$code;
        $storageDir = $instanceDir.DIRECTORY_SEPARATOR.'storage';
        $envPath = $instanceDir.DIRECTORY_SEPARATOR.'.env';
        $nginxPath = $nginxRoot.DIRECTORY_SEPARATOR."{$code}.conf";

        $dbDatabase = $dbPrefix.$code;
        $dbUsername = substr('mc_'.$code, 0, 32);
        $dbPassword = Str::random(24);
        $appKey = 'base64:'.base64_encode(random_bytes(32));
        $domain = strtolower(trim((string) $data['domain']));
        $name = trim((string) $data['name']);

        foreach ([
            $storageDir.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'private',
            $storageDir.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'public',
            $storageDir.DIRECTORY_SEPARATOR.'framework'.DIRECTORY_SEPARATOR.'cache',
            $storageDir.DIRECTORY_SEPARATOR.'framework'.DIRECTORY_SEPARATOR.'sessions',
            $storageDir.DIRECTORY_SEPARATOR.'framework'.DIRECTORY_SEPARATOR.'views',
            $storageDir.DIRECTORY_SEPARATOR.'logs',
            $nginxRoot,
        ] as $dir) {
            File::ensureDirectoryExists($dir, 0755);
        }

        $envContents = implode("\n", [
            'APP_NAME="'.str_replace('"', '\"', $name).'"',
            "APP_ENV={$appEnv}",
            "APP_KEY={$appKey}",
            'APP_DEBUG=false',
            "APP_URL=https://{$domain}",
            'APP_MODE=clinic',
            "CLINIC_CODE={$code}",
            'APP_STORAGE_PATH="'.str_replace('\\', '/', $storageDir).'"',
            '',
            "DB_CONNECTION={$dbDriver}",
            "DB_HOST={$dbHost}",
            "DB_PORT={$dbPort}",
            "DB_DATABASE={$dbDatabase}",
            "DB_USERNAME={$dbUsername}",
            "DB_PASSWORD={$dbPassword}",
            '',
            "SESSION_COOKIE={$code}_session",
            "CACHE_PREFIX={$code}_cache",
            'FORCE_HTTPS=true',
            '',
        ]);

        File::put($envPath, $envContents);

        $publicPath = str_replace('\\', '/', rtrim($coreReleasePath, '/\\').'/public');
        $normalizedStorage = str_replace('\\', '/', $storageDir);
        $normalizedEnv = str_replace('\\', '/', $envPath);

        $nginxConfig = <<<NGINX
server {
    listen 80;
    server_name {$domain};
    root {$publicPath};
    index index.php;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \.php\$ {
        include fastcgi_params;
        fastcgi_pass {$phpFpmSocket};
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        fastcgi_param APP_ENV_FILE "{$normalizedEnv}";
        fastcgi_param APP_STORAGE_PATH "{$normalizedStorage}";
        fastcgi_param CLINIC_CODE "{$code}";
        fastcgi_param APP_MODE "clinic";
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
NGINX;

        File::put($nginxPath, $nginxConfig);

        $instance = ClinicInstance::query()->create([
            'code' => $code,
            'name' => $name,
            'domain' => $domain,
            'admin_email' => strtolower(trim((string) $data['admin_email'])),
            'status' => 'active',
            'db_driver' => $dbDriver,
            'db_host' => $dbHost,
            'db_port' => $dbPort,
            'db_database' => $dbDatabase,
            'db_username' => $dbUsername,
            'db_password' => $dbPassword,
            'app_key' => $appKey,
            'storage_path' => $storageDir,
            'env_path' => $envPath,
            'nginx_config_path' => $nginxPath,
            'provisioned_at' => now(),
            'created_by' => $actor?->id,
            'notes' => $data['notes'] ?? null,
        ]);

        $this->auditLogger->log(
            event: 'clinic_provisioned',
            auditable: $instance,
            description: "Provisioned isolated clinic instance {$instance->code} ({$instance->domain})",
            newValues: [
                'code' => $instance->code,
                'domain' => $instance->domain,
                'db_database' => $instance->db_database,
                'db_password' => $dbPassword,
                'app_key' => $appKey,
            ],
        );

        return $instance;
    }

    public function updateStatus(ClinicInstance $instance, string $status, ?User $actor = null): ClinicInstance
    {
        $oldStatus = $instance->status;
        $instance->update(['status' => $status]);

        $this->auditLogger->log(
            event: 'clinic_status_changed',
            auditable: $instance,
            description: "Changed clinic instance {$instance->code} status from {$oldStatus} to {$status}",
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $status],
        );

        return $instance->fresh();
    }
}
