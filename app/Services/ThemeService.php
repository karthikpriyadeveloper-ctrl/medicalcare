<?php

namespace App\Services;

use App\Models\User;
use App\Models\WebsiteSetting;

class ThemeService
{
    public const DEFAULT_PRIMARY = '#0b63ce';

    public const DEFAULT_SECONDARY = '#38bdf8';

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
     * Curated visual color swatches for Website Settings.
     *
     * @return list<array{name: string, hex: string}>
     */
    public static function colorSwatches(): array
    {
        return [
            ['name' => 'Clinical Blue', 'hex' => '#0b63ce'],
            ['name' => 'Sky Blue', 'hex' => '#0284c7'],
            ['name' => 'Light Blue', 'hex' => '#38bdf8'],
            ['name' => 'Royal Navy', 'hex' => '#1e3a8a'],
            ['name' => 'Teal', 'hex' => '#0ea5a4'],
            ['name' => 'Mint Green', 'hex' => '#10b981'],
            ['name' => 'Emerald', 'hex' => '#16a34a'],
            ['name' => 'Indigo', 'hex' => '#4f46e5'],
            ['name' => 'Slate', 'hex' => '#475569'],
        ];
    }

    /**
     * Healthcare preset color palettes (white & light-blue first).
     *
     * @return array<string, array{name: string, description: string, primary: string, secondary: string}>
     */
    public static function presets(): array
    {
        return [
            'medicare_sky' => [
                'name' => 'Classic Hospital Blue & Sky',
                'description' => 'Clean medical blue paired with fresh light sky accents',
                'primary' => '#0b63ce',
                'secondary' => '#38bdf8',
            ],
            'sky_breeze' => [
                'name' => 'Sky Blue Breeze',
                'description' => 'Airy modern hospital sky blue with soft cyan highlights',
                'primary' => '#0284c7',
                'secondary' => '#38bdf8',
            ],
            'royal_navy' => [
                'name' => 'Royal Navy Clinical',
                'description' => 'Authoritative hospital navy with crisp sky blue',
                'primary' => '#1e3a8a',
                'secondary' => '#0284c7',
            ],
            'clinical_teal' => [
                'name' => 'Clinical Blue & Teal',
                'description' => 'Trustworthy healthcare blue with calm clinical teal',
                'primary' => '#0b63ce',
                'secondary' => '#0ea5a4',
            ],
            'emerald_care' => [
                'name' => 'Wellness Emerald',
                'description' => 'Natural healing green paired with light teal',
                'primary' => '#16a34a',
                'secondary' => '#0ea5a4',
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
     * Resolve the active clinic's theme configuration cleanly from website_settings.
     *
     * @param  array<string, ?string>|null  $websiteSettings
     * @return array<string, string>
     */
    public static function resolveClinicTheme(?array $websiteSettings = null): array
    {
        $siteMap = $websiteSettings ?? WebsiteSetting::allAsMap();

        $primary = self::sanitizeHex(
            $siteMap['theme_primary_color'] ?? null,
            self::DEFAULT_PRIMARY
        );
        $secondary = self::sanitizeHex(
            $siteMap['theme_secondary_color'] ?? null,
            self::DEFAULT_SECONDARY
        );
        $preset = (string) ($siteMap['theme_preset'] ?? self::DEFAULT_PRESET);
        $mode = self::sanitizeMode(
            $siteMap['theme_mode'] ?? null,
            self::DEFAULT_MODE
        );

        $primaryOn = self::contrastTextHex($primary);
        $secondaryOn = self::contrastTextHex($secondary);

        return [
            'primary' => $primary,
            'primary_dark' => self::darkenHex($primary, 0.20),
            'primary_light' => self::mixWithWhite($primary, 0.91),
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
