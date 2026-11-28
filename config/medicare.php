<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Operating Mode
    |--------------------------------------------------------------------------
    |
    | Supported modes: "clinic", "central"
    | - "clinic": Isolated single-clinic runtime with its own database, storage,
    |             APP_KEY, settings, staff, and patient records.
    | - "central": Super Admin control plane for provisioning and managing
    |              independent clinic instances.
    |
    */
    'mode' => env('APP_MODE', 'clinic'),

    /*
    |--------------------------------------------------------------------------
    | Clinic Instance Identifier
    |--------------------------------------------------------------------------
    |
    | Unique short code for this clinic instance (e.g. "clinic_a"). Used to
    | namespace cache keys, session cookies, and Redis prefixes.
    |
    */
    'clinic_code' => env('CLINIC_CODE', 'default'),

    /*
    |--------------------------------------------------------------------------
    | Security Configuration
    |--------------------------------------------------------------------------
    */
    'security' => [
        'force_https' => (bool) env('FORCE_HTTPS', false),
        'hsts_max_age' => (int) env('SECURITY_HSTS_MAX_AGE', 31536000),
        'frame_options' => env('SECURITY_FRAME_OPTIONS', 'SAMEORIGIN'),
        'referrer_policy' => env('SECURITY_REFERRER_POLICY', 'strict-origin-when-cross-origin'),
        'login_max_attempts' => (int) env('SECURITY_LOGIN_MAX_ATTEMPTS', 5),
        'login_decay_seconds' => (int) env('SECURITY_LOGIN_DECAY_SECONDS', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Multi-Instance Provisioning Configuration (Central Mode)
    |--------------------------------------------------------------------------
    */
    'provisioning' => [
        'driver' => env('CLINIC_PROVISIONING_DRIVER', 'mysql'),
        'admin_connection' => env('CLINIC_PROVISIONING_CONNECTION', 'central_admin'),
        'db_prefix' => env('CLINIC_DB_PREFIX', 'medicare_clinic_'),
        'db_host' => env('CLINIC_DB_HOST', env('DB_HOST', '127.0.0.1')),
        'db_port' => (string) env('CLINIC_DB_PORT', env('DB_PORT', '3306')),
        'instances_root' => env('CLINIC_INSTANCES_ROOT', storage_path('app/clinics')),
        'nginx_sites_path' => env('CLINIC_NGINX_SITES_PATH', storage_path('app/nginx-sites')),
        'base_domain' => env('CLINIC_BASE_DOMAIN', 'medicare.local'),
        'php_fpm_socket' => env('CLINIC_PHP_FPM_SOCKET', 'unix:/run/php/php8.4-fpm.sock'),
        'core_release_path' => env('CLINIC_CORE_RELEASE_PATH', base_path()),
        'default_app_env' => env('CLINIC_DEFAULT_APP_ENV', 'production'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Backup Configuration
    |--------------------------------------------------------------------------
    */
    'backups' => [
        'disk' => env('CLINIC_BACKUP_DISK', 'local'),
        'directory' => env('CLINIC_BACKUP_DIR', 'backups'),
        'retention_days' => (int) env('CLINIC_BACKUP_RETENTION_DAYS', 30),
        'mysqldump_binary' => env('MYSQLDUMP_BINARY', 'mysqldump'),
    ],

];
