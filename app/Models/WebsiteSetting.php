<?php

namespace App\Models;

use App\Support\WebsiteSettingsDefaults;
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

        if (array_key_exists($key, $all) && $all[$key] !== null) {
            return $all[$key];
        }

        return $default;
    }

    /**
     * @return array<string, ?string>
     */
    public static function allAsMap(): array
    {
        $key = static::cacheKey();

        if (! app()->runningUnitTests() && isset(self::$requestMemo[$key])) {
            return self::$requestMemo[$key];
        }

        $defaults = WebsiteSettingsDefaults::defaultsMap();

        try {
            $dbMap = Cache::remember($key, 300, function (): array {
                return static::query()->pluck('value', 'key')->all();
            });

            $merged = array_merge($defaults, $dbMap);

            if (! app()->runningUnitTests()) {
                self::$requestMemo[$key] = $merged;
            }

            return $merged;
        } catch (\Throwable) {
            return $defaults;
        }
    }

    /**
     * Persist one or more settings safely using canonical metadata and bust the cache.
     *
     * @param  array<string, ?string>  $values
     */
    public static function putMany(array $values, string $fallbackGroup = 'general'): void
    {
        $metaMap = WebsiteSettingsDefaults::keyedDefinitions();

        foreach ($values as $key => $value) {
            $meta = $metaMap[$key] ?? [
                'group' => $fallbackGroup,
                'label' => ucwords(str_replace('_', ' ', $key)),
                'type' => 'text',
            ];

            static::query()->updateOrCreate(
                ['key' => $key],
                [
                    'value' => $value,
                    'group' => $meta['group'],
                    'label' => $meta['label'],
                    'type' => $meta['type'],
                ]
            );
        }

        static::clearCache();
    }

    public static function clearCache(): void
    {
        $key = static::cacheKey();
        unset(self::$requestMemo[$key]);
        Cache::forget($key);
    }
}
