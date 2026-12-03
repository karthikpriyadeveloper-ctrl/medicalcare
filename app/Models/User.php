<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Support\SchemaMemo;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'normalized_phone',
        'password',
        'role',
        'avatar',
        'is_active',
        'theme_preference',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $user): void {
            if (
                ($user->isDirty('phone') || ($user->phone !== null && $user->normalized_phone === null))
                && SchemaMemo::hasColumn('users', 'normalized_phone')
            ) {
                $normalized = self::normalizePhone($user->phone);
                $user->normalized_phone = $normalized !== '' ? $normalized : null;
            }
        });
    }

    public static function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?: '';

        if (strlen($digits) > 10) {
            return substr($digits, -10);
        }

        return $digits;
    }

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }

    public function canAccessAdminPanel(): bool
    {
        return $this->is_active && ($this->isAdmin() || $this->isSuperAdmin());
    }
}
