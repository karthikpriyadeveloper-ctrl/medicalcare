<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class WebsiteSetting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
        'group',
        'label',
        'type',
    ];

    public static function cacheKey(): string
    {
        $clinicCode = (string) config('medicare.clinic_code', 'default');
        $connection = DB::getDefaultConnection();

        return "website_settings_map:{$clinicCode}:{$connection}";
    }

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $all = static::allAsMap();

        return $all[$key] ?? $default;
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
