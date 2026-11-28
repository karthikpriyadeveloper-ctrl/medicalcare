<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AuditLogger
{
    /**
     * Keys redacted from audit payloads to prevent credential or secret exposure.
     *
     * @var list<string>
     */
    private const REDACTED_SUBSTRINGS = [
        'password',
        'secret',
        'token',
        'app_key',
        'signature',
        'db_pass',
        'credential',
    ];

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function log(
        string $event,
        ?Model $auditable = null,
        ?string $description = null,
        ?array $oldValues = null,
        ?array $newValues = null,
    ): ?AuditLog {
        try {
            if (! Schema::hasTable('audit_logs')) {
                return null;
            }

            $user = Auth::user();
            $role = null;
            if ($user) {
                $role = $user->role instanceof UserRole ? $user->role->value : (string) $user->role;
            }

            $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

            return AuditLog::query()->create([
                'user_id' => $user?->id,
                'user_name' => $user?->name,
                'user_role' => $role,
                'event' => $event,
                'auditable_type' => $auditable ? $auditable::class : null,
                'auditable_id' => $auditable?->getKey(),
                'description' => $description ? Str::limit($description, 250) : null,
                'old_values' => $oldValues !== null ? $this->redact($oldValues) : null,
                'new_values' => $newValues !== null ? $this->redact($newValues) : null,
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent() ? Str::limit((string) $request->userAgent(), 250) : null,
                'url' => $request?->fullUrl() ? Str::limit($request->fullUrl(), 250) : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public function redact(array $values): array
    {
        $sanitized = [];

        foreach ($values as $key => $value) {
            $lowerKey = strtolower((string) $key);
            $isSensitive = false;
            foreach (self::REDACTED_SUBSTRINGS as $needle) {
                if (str_contains($lowerKey, $needle)) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive) {
                $sanitized[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $sanitized[$key] = $this->redact($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }
}
