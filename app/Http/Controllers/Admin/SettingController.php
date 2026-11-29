<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClinicSetting;
use App\Models\WebsiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * @var list<string>
     */
    private const SHARED_IDENTITY_KEYS = [
        'clinic_name',
        'clinic_phone',
        'clinic_email',
        'clinic_address',
        'tax_rate',
    ];

    private const MAX_LOGO_DATA_URI_BYTES = 55000;

    public function index(): View
    {
        $settings = WebsiteSetting::query()
            ->where('key', '!=', 'clinic_logo')
            ->orderBy('group')
            ->orderBy('id')
            ->get()
            ->groupBy('group');

        $clinicSettingsGroups = ClinicSetting::query()
            ->where('key', '!=', 'clinic_logo')
            ->orderBy('group')
            ->orderBy('id')
            ->get()
            ->groupBy('group');

        $currentLogo = WebsiteSetting::getValue('clinic_logo') ?: ClinicSetting::getValue('clinic_logo');

        return view('admin.settings.index', compact('settings', 'clinicSettingsGroups', 'currentLogo'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'clinic_logo' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_clinic_logo' => ['nullable', 'boolean'],
            'settings' => ['nullable', 'array'],
            'settings.*' => ['nullable', 'string', 'max:2000'],
            'clinic_settings' => ['nullable', 'array'],
            'clinic_settings.*' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($request->hasFile('clinic_logo')) {
            /** @var UploadedFile $logoFile */
            $logoFile = $request->file('clinic_logo');
            $logoDataUri = $this->encodeLogoAsDataUri($logoFile);

            WebsiteSetting::query()->updateOrCreate(
                ['key' => 'clinic_logo'],
                [
                    'value' => $logoDataUri,
                    'group' => 'general',
                    'label' => 'Clinic Logo',
                    'type' => 'image',
                ]
            );

            ClinicSetting::query()->updateOrCreate(
                ['key' => 'clinic_logo'],
                [
                    'value' => $logoDataUri,
                    'group' => 'clinic',
                    'label' => 'Clinic Logo',
                    'type' => 'image',
                    'is_secret' => false,
                ]
            );
        } elseif ($request->boolean('remove_clinic_logo')) {
            WebsiteSetting::query()->where('key', 'clinic_logo')->update(['value' => null]);
            ClinicSetting::query()->where('key', 'clinic_logo')->update(['value' => null]);
        }

        $websiteSettingsByKey = WebsiteSetting::query()
            ->where('key', '!=', 'clinic_logo')
            ->get()
            ->keyBy('key');
        $clinicSettingsByKey = ClinicSetting::query()
            ->where('key', '!=', 'clinic_logo')
            ->get()
            ->keyBy('key');
        $explicitlyChangedWebsiteKeys = [];

        foreach ($validated['settings'] ?? [] as $key => $value) {
            $setting = $websiteSettingsByKey->get($key);
            if (! $setting) {
                continue;
            }

            if ((string) ($setting->value ?? '') !== (string) ($value ?? '')) {
                $setting->update(['value' => $value]);
                $explicitlyChangedWebsiteKeys[$key] = true;
            }
        }

        foreach ($validated['clinic_settings'] ?? [] as $key => $value) {
            $clinicSetting = $clinicSettingsByKey->get($key);
            if (! $clinicSetting) {
                continue;
            }

            $clinicValueChanged = (string) ($clinicSetting->value ?? '') !== (string) ($value ?? '');
            if ($clinicValueChanged) {
                $clinicSetting->update(['value' => $value]);
            }

            // Sync overlapping website identity keys only when the clinic setting changed and the website copy was not independently edited
            if (
                $clinicValueChanged
                && in_array($key, self::SHARED_IDENTITY_KEYS, true)
                && ! isset($explicitlyChangedWebsiteKeys[$key])
            ) {
                $websiteSetting = $websiteSettingsByKey->get($key);
                if ($websiteSetting) {
                    $websiteSetting->update(['value' => $value]);
                }
            }
        }

        WebsiteSetting::clearCache();
        ClinicSetting::clearCache();

        return back()->with('success', 'Clinic and website settings saved successfully.');
    }

    /**
     * Optimize and encode an uploaded clinic logo as a compact Data URI so it persists safely in the database across deployments.
     */
    private function encodeLogoAsDataUri(UploadedFile $file): string
    {
        $raw = file_get_contents($file->getRealPath());
        if ($raw === false || $raw === '') {
            throw ValidationException::withMessages([
                'clinic_logo' => 'Unable to read the uploaded logo file.',
            ]);
        }

        if (! function_exists('imagecreatefromstring')) {
            $mime = $file->getMimeType() ?: 'image/png';
            $dataUri = 'data:'.$mime.';base64,'.base64_encode($raw);
            if (strlen($dataUri) > self::MAX_LOGO_DATA_URI_BYTES) {
                throw ValidationException::withMessages([
                    'clinic_logo' => 'Logo file is too large. Please upload a smaller PNG or JPG logo (under 40 KB).',
                ]);
            }

            return $dataUri;
        }

        $source = @imagecreatefromstring($raw);
        if ($source === false) {
            throw ValidationException::withMessages([
                'clinic_logo' => 'The uploaded file is not a valid PNG, JPG, or WebP image.',
            ]);
        }

        $srcWidth = imagesx($source);
        $srcHeight = imagesy($source);
        if ($srcWidth <= 0 || $srcHeight <= 0) {
            imagedestroy($source);

            throw ValidationException::withMessages([
                'clinic_logo' => 'The uploaded logo has invalid image dimensions.',
            ]);
        }

        foreach ([240, 180, 140] as $maxDim) {
            $resized = $this->resizePreservingAspect($source, $srcWidth, $srcHeight, $maxDim);

            // Try lossless PNG first (best for crisp clinic logos with transparency)
            $pngUri = $this->encodeGdImage($resized, 'png');
            if ($pngUri !== null && strlen($pngUri) <= self::MAX_LOGO_DATA_URI_BYTES) {
                imagedestroy($resized);
                imagedestroy($source);

                return $pngUri;
            }

            // Fall back to high-quality WebP (preserves transparency at much smaller size)
            if (function_exists('imagewebp')) {
                $webpUri = $this->encodeGdImage($resized, 'webp', 85);
                if ($webpUri !== null && strlen($webpUri) <= self::MAX_LOGO_DATA_URI_BYTES) {
                    imagedestroy($resized);
                    imagedestroy($source);

                    return $webpUri;
                }
            }

            // Fall back to JPEG on clean white background
            $jpegUri = $this->encodeGdImage($resized, 'jpeg', 85);
            if ($jpegUri !== null && strlen($jpegUri) <= self::MAX_LOGO_DATA_URI_BYTES) {
                imagedestroy($resized);
                imagedestroy($source);

                return $jpegUri;
            }

            imagedestroy($resized);
        }

        imagedestroy($source);

        throw ValidationException::withMessages([
            'clinic_logo' => 'Could not compress the uploaded logo to a web-friendly size. Please upload a simpler PNG/JPG logo.',
        ]);
    }

    private function resizePreservingAspect(\GdImage $source, int $srcWidth, int $srcHeight, int $maxDim): \GdImage
    {
        $scale = min(1.0, $maxDim / max($srcWidth, $srcHeight));
        $targetWidth = max(1, (int) round($srcWidth * $scale));
        $targetHeight = max(1, (int) round($srcHeight * $scale));

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $transparent);

        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $srcWidth, $srcHeight);

        return $canvas;
    }

    private function encodeGdImage(\GdImage $image, string $format, int $quality = 85): ?string
    {
        ob_start();
        $ok = false;
        $mime = 'image/png';

        if ($format === 'png') {
            $ok = imagepng($image, null, 9);
            $mime = 'image/png';
        } elseif ($format === 'webp' && function_exists('imagewebp')) {
            $ok = imagewebp($image, null, $quality);
            $mime = 'image/webp';
        } elseif ($format === 'jpeg') {
            $w = imagesx($image);
            $h = imagesy($image);
            $flat = imagecreatetruecolor($w, $h);
            $white = imagecolorallocate($flat, 255, 255, 255);
            imagefilledrectangle($flat, 0, 0, $w, $h, $white);
            imagecopy($flat, $image, 0, 0, 0, 0, $w, $h);
            $ok = imagejpeg($flat, null, $quality);
            imagedestroy($flat);
            $mime = 'image/jpeg';
        }

        $bytes = ob_get_clean();
        if (! $ok || $bytes === false || $bytes === '') {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }
}
