<?php

namespace App\Services;

use App\Models\ClinicSetting;
use App\Models\User;
use App\Models\WebsiteSetting;

class ThemeService
{
    public const DEFAULT_PRIMARY = '#0b63ce';

    public const DEFAULT_SECONDARY = '#0ea5a4';

    public const DEFAULT_PRESET = 'medicare_sky';

    public const DEFAULT_MODE = 'light';

    /**
     * @var list<string>
     */
    public const THEME_SETTING_KEYS = [
        'theme_primary_color',
        'theme_secondary_color',
        'theme_preset',
        'theme_mode',
    ];

    /**
     * @var list<string>
     */
    public const VALID_MODES = ['light', 'dark', 'system'];

    /**
     * All 19 curated visual color swatches for Clinic Settings.
     *
     * @return list<array{name: string, hex: string}>
     */
    public static function colorSwatches(): array
    {
        return [
            ['name' => 'Blue', 'hex' => '#2563eb'],
            ['name' => 'Light Blue', 'hex' => '#38bdf8'],
            ['name' => 'Navy', 'hex' => '#1e3a8a'],
            ['name' => 'Sky Blue', 'hex' => '#0284c7'],
            ['name' => 'Green', 'hex' => '#16a34a'],
            ['name' => 'Mint Green', 'hex' => '#10b981'],
            ['name' => 'Teal', 'hex' => '#0ea5a4'],
            ['name' => 'Purple', 'hex' => '#7c3aed'],
            ['name' => 'Lavender', 'hex' => '#a78bfa'],
            ['name' => 'Pink', 'hex' => '#ec4899'],
            ['name' => 'Rose', 'hex' => '#e11d48'],
            ['name' => 'Red', 'hex' => '#dc2626'],
            ['name' => 'Orange', 'hex' => '#ea580c'],
            ['name' => 'Yellow', 'hex' => '#eab308'],
            ['name' => 'Amber', 'hex' => '#d97706'],
            ['name' => 'Brown', 'hex' => '#854d0e'],
            ['name' => 'Grey', 'hex' => '#64748b'],
            ['name' => 'Black', 'hex' => '#111827'],
            ['name' => 'White', 'hex' => '#ffffff'],
        ];
    }

    /**
     * Attractive healthcare preset color palettes.
     *
     * @return array<string, array{name: string, description: string, primary: string, secondary: string}>
     */
    public static function presets(): array
    {
        return [
            'medicare_sky' => [
                'name' => 'Medicare Sky & Mint',
                'description' => 'Fresh clinical blue paired with calm mint teal',
                'primary' => '#0b63ce',
                'secondary' => '#0ea5a4',
            ],
            'soft_teal' => [
                'name' => 'Soft Teal Wellness',
                'description' => 'Airy teal primary with soothing mint accents',
                'primary' => '#0ea5a4',
                'secondary' => '#10b981',
            ],
            'sky_breeze' => [
                'name' => 'Sky Blue Breeze',
                'description' => 'Bright sky blue with light cyan highlights',
                'primary' => '#0284c7',
                'secondary' => '#38bdf8',
            ],
            'royal_navy' => [
                'name' => 'Royal Navy Clinical',
                'description' => 'Authoritative hospital navy with crisp sky blue',
                'primary' => '#1e3a8a',
                'secondary' => '#0284c7',
            ],
            'emerald_care' => [
                'name' => 'Emerald Family Care',
                'description' => 'Natural healing green paired with light teal',
                'primary' => '#16a34a',
                'secondary' => '#0ea5a4',
            ],
            'lavender_calm' => [
                'name' => 'Lavender Calm',
                'description' => 'Modern purple & soft lavender wellness palette',
                'primary' => '#7c3aed',
                'secondary' => '#a78bfa',
            ],
            'rose_pediatric' => [
                'name' => 'Rose & Pink Care',
                'description' => 'Warm rose suited for maternity & pediatric care',
                'primary' => '#e11d48',
                'secondary' => '#ec4899',
            ],
            'warm_amber' => [
                'name' => 'Warm Amber Clinic',
                'description' => 'Approachable amber gold with energetic orange',
                'primary' => '#d97706',
                'secondary' => '#ea580c',
            ],
        ];
    }

    public static function sanitizeHex(?string $hex, string $fallback): string
    {
        if (! is_string($hex)) {
            return $fallback;
        }

        $trimmed = strtolower(trim($hex));
        if (preg_match('/^#[0-9a-f]{6}$/', $trimmed) === 1) {
            return $trimmed;
        }

        if (preg_match('/^#[0-9a-f]{3}$/', $trimmed) === 1) {
            return '#'.$trimmed[1].$trimmed[1].$trimmed[2].$trimmed[2].$trimmed[3].$trimmed[3];
        }

        return $fallback;
    }

    public static function sanitizeMode(?string $mode, string $fallback = self::DEFAULT_MODE): string
    {
        if (is_string($mode)) {
            $normalized = strtolower(trim($mode));
            if (in_array($normalized, self::VALID_MODES, true)) {
                return $normalized;
            }
        }

        return $fallback;
    }

    /**
     * Resolve the active clinic's theme configuration cleanly (isolated per clinic instance).
     *
     * @param  array<string, ?string>|null  $websiteSettings
     * @return array<string, string>
     */
    public static function resolveClinicTheme(?array $websiteSettings = null): array
    {
        $clinicMap = ClinicSetting::allAsMap();
        $siteMap = $websiteSettings ?? WebsiteSetting::allAsMap();

        $primary = self::sanitizeHex(
            $clinicMap['theme_primary_color'] ?? $siteMap['theme_primary_color'] ?? null,
            self::DEFAULT_PRIMARY
        );
        $secondary = self::sanitizeHex(
            $clinicMap['theme_secondary_color'] ?? $siteMap['theme_secondary_color'] ?? null,
            self::DEFAULT_SECONDARY
        );
        $preset = (string) ($clinicMap['theme_preset'] ?? $siteMap['theme_preset'] ?? self::DEFAULT_PRESET);
        $mode = self::sanitizeMode(
            $clinicMap['theme_mode'] ?? $siteMap['theme_mode'] ?? null,
            self::DEFAULT_MODE
        );

        // When admin selects pure white or very pale yellow as primary, ensure readable dark borders/accent helpers exist
        $primaryOn = self::contrastTextHex($primary);
        $secondaryOn = self::contrastTextHex($secondary);

        return [
            'primary' => $primary,
            'primary_dark' => self::darkenHex($primary, 0.20),
            'primary_light' => self::mixWithWhite($primary, 0.90),
            'primary_rgb' => self::hexToRgbString($primary),
            'on_primary' => $primaryOn,
            'primary_is_light' => $primaryOn === '#0f172a' ? '1' : '0',
            'secondary' => $secondary,
            'secondary_dark' => self::darkenHex($secondary, 0.20),
            'secondary_light' => self::mixWithWhite($secondary, 0.90),
            'secondary_rgb' => self::hexToRgbString($secondary),
            'on_secondary' => $secondaryOn,
            'preset' => $preset !== '' ? $preset : 'custom',
            'mode' => $mode,
            'clinic_code' => (string) config('medicare.clinic_code', 'default'),
        ];
    }

    public static function cookieName(): string
    {
        $code = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) config('medicare.clinic_code', 'default')) ?: 'default';

        return 'mc_theme_'.$code;
    }

    public static function resolveUserMode(?User $user, ?string $cookieMode = null, ?array $websiteSettings = null): string
    {
        if ($user && is_string($user->theme_preference) && in_array($user->theme_preference, self::VALID_MODES, true)) {
            return $user->theme_preference;
        }

        if (is_string($cookieMode) && in_array($cookieMode, self::VALID_MODES, true)) {
            return $cookieMode;
        }

        return self::resolveClinicTheme($websiteSettings)['mode'];
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    public static function hexToRgb(string $hex): array
    {
        $clean = ltrim(self::sanitizeHex($hex, self::DEFAULT_PRIMARY), '#');

        return [
            hexdec(substr($clean, 0, 2)),
            hexdec(substr($clean, 2, 2)),
            hexdec(substr($clean, 4, 2)),
        ];
    }

    public static function hexToRgbString(string $hex): string
    {
        [$r, $g, $b] = self::hexToRgb($hex);

        return "{$r}, {$g}, {$b}";
    }

    public static function darkenHex(string $hex, float $ratio = 0.20): string
    {
        [$r, $g, $b] = self::hexToRgb($hex);
        $factor = max(0.0, min(1.0, 1.0 - $ratio));

        return sprintf(
            '#%02x%02x%02x',
            (int) round($r * $factor),
            (int) round($g * $factor),
            (int) round($b * $factor)
        );
    }

    public static function mixWithWhite(string $hex, float $whiteWeight = 0.90): string
    {
        [$r, $g, $b] = self::hexToRgb($hex);
        $w = max(0.0, min(1.0, $whiteWeight));

        return sprintf(
            '#%02x%02x%02x',
            (int) round($r * (1.0 - $w) + 255 * $w),
            (int) round($g * (1.0 - $w) + 255 * $w),
            (int) round($b * (1.0 - $w) + 255 * $w)
        );
    }

    /**
     * Compute accessible foreground color (#0f172a or #ffffff) using WCAG relative luminance.
     */
    public static function contrastTextHex(string $hex): string
    {
        [$r, $g, $b] = self::hexToRgb($hex);

        $toLinear = static function (int $channel): float {
            $srgb = $channel / 255;

            return $srgb <= 0.03928 ? $srgb / 12.92 : (($srgb + 0.055) / 1.055) ** 2.4;
        };

        $luminance = 0.2126 * $toLinear($r) + 0.7152 * $toLinear($g) + 0.0722 * $toLinear($b);

        return $luminance > 0.48 ? '#0f172a' : '#ffffff';
    }
}
