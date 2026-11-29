<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class WebsiteSetting extends Model
{
    /**
     * In-request memory cache keyed by cacheKey() to avoid repeated cache store lookups.
     *
     * @var array<string, array<string, ?string>>
     */
    private static array $requestMemo = [];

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
        $key = static::cacheKey();

        if (isset(self::$requestMemo[$key])) {
            return self::$requestMemo[$key];
        }

        try {
            $map = Cache::remember($key, 300, function (): array {
                return static::query()->pluck('value', 'key')->all();
            });

            return self::$requestMemo[$key] = $map;
        } catch (\Throwable) {
            return [];
        }
    }

    public static function clearCache(): void
    {
        $key = static::cacheKey();
        unset(self::$requestMemo[$key]);
        Cache::forget($key);
    }
}
