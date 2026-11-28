<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ClinicSetting extends Model
{
    use Auditable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
        'group',
        'label',
        'type',
        'is_secret',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_secret' => 'boolean',
        ];
    }

    public static function cacheKey(): string
    {
        $clinicCode = (string) config('medicare.clinic_code', 'default');
        $connection = DB::getDefaultConnection();

        return "clinic_settings_map:{$clinicCode}:{$connection}";
    }

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $all = static::allAsMap();

        if (array_key_exists($key, $all) && $all[$key] !== null) {
            return $all[$key];
        }

        return WebsiteSetting::getValue($key, $default);
    }

    public static function setValue(string $key, ?string $value, string $group = 'clinic', ?string $label = null, string $type = 'text'): self
    {
        $record = static::query()->updateOrCreate(
            ['key' => $key],
            array_filter([
                'value' => $value,
                'group' => $group,
                'label' => $label,
                'type' => $type,
            ], fn ($v): bool => $v !== null)
        );

        static::clearCache();

        return $record;
    }

    /**
     * @return array<string, ?string>
     */
    public static function allAsMap(): array
    {
        try {
            return Cache::remember(static::cacheKey(), 300, function (): array {
                return static::query()->pluck('value', 'key')->all();
            });
        } catch (\Throwable) {
            return [];
        }
    }

    public static function clearCache(): void
    {
        Cache::forget(static::cacheKey());
    }
}
