<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClinicInstance extends Model
{
    use Auditable, HasFactory;

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        'provisioning' => 'Provisioning',
        'active' => 'Active',
        'suspended' => 'Suspended',
        'archived' => 'Archived',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'domain',
        'admin_email',
        'status',
        'db_driver',
        'db_host',
        'db_port',
        'db_database',
        'db_username',
        'db_password',
        'app_key',
        'storage_path',
        'env_path',
        'nginx_config_path',
        'provisioned_at',
        'last_backup_at',
        'created_by',
        'notes',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'db_password',
        'app_key',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'db_password' => 'encrypted',
            'app_key' => 'encrypted',
            'provisioned_at' => 'datetime',
            'last_backup_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function backups(): HasMany
    {
        return $this->hasMany(ClinicBackup::class)->latest('id');
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'active' => 'bg-success-subtle text-success-emphasis border border-success-subtle',
            'provisioning' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            'suspended' => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
            default => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
        };
    }
}
