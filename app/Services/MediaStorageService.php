<?php

namespace App\Services;

use App\Models\MediaAsset;
use App\Support\SchemaMemo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaStorageService
{
    private const DEFAULT_MAX_IMAGE_DIMENSION = 1200;

    /**
     * Optimize and persist an uploaded image in the database so it survives ephemeral container redeployments.
     */
    public function storeImage(UploadedFile $file, string $directory = 'uploads', int $maxDimension = self::DEFAULT_MAX_IMAGE_DIMENSION): string
    {
        if (! SchemaMemo::hasTable('media_assets')) {
            return $file->store($directory, 'public');
        }

        $encoded = $this->encodeImageForStorage($file, max(160, $maxDimension));
        if ($encoded === null) {
            return $file->store($directory, 'public');
        }

        $uuid = (string) Str::uuid();

        MediaAsset::query()->create([
            'uuid' => $uuid,
            'directory' => Str::limit(trim($directory, '/'), 60, ''),
            'original_name' => Str::limit((string) $file->getClientOriginalName(), 240, ''),
            'mime_type' => $encoded['mime'],
            'width' => $encoded['width'],
            'height' => $encoded['height'],
            'size_bytes' => $encoded['size'],
            'data_base64' => base64_encode($encoded['bytes']),
        ]);

        return 'media/'.$uuid;
    }

    /**
     * Delete a previously stored media asset or local public image.
     */
    public function delete(?string $path): void
    {
        if (! is_string($path) || $path === '') {
            return;
        }

        if (str_starts_with($path, 'media/')) {
            if (SchemaMemo::hasTable('media_assets')) {
                $uuid = substr($path, 6);
                MediaAsset::query()->where('uuid', $uuid)->delete();
            }

            return;
        }

        if (
            ! str_starts_with($path, 'http://')
            && ! str_starts_with($path, 'https://')
            && ! str_starts_with($path, 'data:image/')
            && Storage::disk('public')->exists($path)
        ) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Resolve a model's stored image reference into a working URL, falling back gracefully if missing.
     */
    public static function resolveUrl(?string $path, string $fallbackAsset): string
    {
        if (! is_string($path) || trim($path) === '') {
            return asset($fallbackAsset);
        }

        $normalized = trim($path);

        if (
            str_starts_with($normalized, 'data:image/')
            || str_starts_with($normalized, 'http://')
            || str_starts_with($normalized, 'https://')
        ) {
            return $normalized;
        }

        if (str_starts_with($normalized, 'media/')) {
            $uuid = substr($normalized, 6);
            if ($uuid !== '') {
                return Route::has('media.show')
                    ? route('media.show', ['uuid' => $uuid])
                    : url('/media/'.$uuid);
            }

            return asset($fallbackAsset);
        }

        $trimmed = ltrim($normalized, '/');

        if (str_starts_with($trimmed, 'images/')) {
            return is_file(public_path($trimmed)) ? asset($trimmed) : asset($fallbackAsset);
        }

        $relative = str_starts_with($trimmed, 'storage/')
            ? substr($trimmed, 8)
            : $trimmed;

        if ($relative !== '' && (Storage::disk('public')->exists($relative) || is_file(public_path('storage/'.$relative)))) {
            return asset('storage/'.$relative);
        }

        return asset($fallbackAsset);
    }

    /**
     * Resolve an optional image setting to a URL, returning null when no image is configured.
     */
    public static function resolveOptionalUrl(?string $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $normalized = trim($path);

        if (
            str_starts_with($normalized, 'data:image/')
            || str_starts_with($normalized, 'http://')
            || str_starts_with($normalized, 'https://')
        ) {
            return $normalized;
        }

        if (str_starts_with($normalized, 'media/')) {
            $uuid = substr($normalized, 6);

            return $uuid !== ''
                ? (Route::has('media.show') ? route('media.show', ['uuid' => $uuid]) : url('/media/'.$uuid))
                : null;
        }

        $trimmed = ltrim($normalized, '/');

        if (str_starts_with($trimmed, 'images/') && is_file(public_path($trimmed))) {
            return asset($trimmed);
        }

        $relative = str_starts_with($trimmed, 'storage/') ? substr($trimmed, 8) : $trimmed;
        if ($relative !== '' && (Storage::disk('public')->exists($relative) || is_file(public_path('storage/'.$relative)))) {
            return asset('storage/'.$relative);
        }

        return null;
    }

    /**
     * @return array{bytes: string, mime: string, width: ?int, height: ?int, size: int}|null
     */
    private function encodeImageForStorage(UploadedFile $file, int $maxDimension): ?array
    {
        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath)) {
            return null;
        }

        $raw = file_get_contents($realPath);
        if ($raw === false || $raw === '') {
            return null;
        }

        $mime = $file->getMimeType() ?: 'image/jpeg';

        if (! function_exists('imagecreatefromstring')) {
            return [
                'bytes' => $raw,
                'mime' => $mime,
                'width' => null,
                'height' => null,
                'size' => strlen($raw),
            ];
        }

        $source = @imagecreatefromstring($raw);
        if ($source === false) {
            return [
                'bytes' => $raw,
                'mime' => $mime,
                'width' => null,
                'height' => null,
                'size' => strlen($raw),
            ];
        }

        $srcWidth = imagesx($source);
        $srcHeight = imagesy($source);

        if ($srcWidth <= 0 || $srcHeight <= 0) {
            imagedestroy($source);

            return null;
        }

        $scale = min(1.0, $maxDimension / max($srcWidth, $srcHeight));
        $targetWidth = max(1, (int) round($srcWidth * $scale));
        $targetHeight = max(1, (int) round($srcHeight * $scale));

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $transparent);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $srcWidth, $srcHeight);

        imagedestroy($source);

        $bytes = null;
        $outputMime = $mime;

        if (function_exists('imagewebp')) {
            ob_start();
            $ok = imagewebp($canvas, null, 82);
            $encodedBytes = ob_get_clean();
            if ($ok && is_string($encodedBytes) && $encodedBytes !== '') {
                $bytes = $encodedBytes;
                $outputMime = 'image/webp';
            }
        }

        if ($bytes === null && $mime === 'image/png') {
            ob_start();
            $ok = imagepng($canvas, null, 7);
            $encodedBytes = ob_get_clean();
            if ($ok && is_string($encodedBytes) && $encodedBytes !== '') {
                $bytes = $encodedBytes;
                $outputMime = 'image/png';
            }
        }

        if ($bytes === null) {
            $flat = imagecreatetruecolor($targetWidth, $targetHeight);
            $white = imagecolorallocate($flat, 255, 255, 255);
            imagefilledrectangle($flat, 0, 0, $targetWidth, $targetHeight, $white);
            imagecopy($flat, $canvas, 0, 0, 0, 0, $targetWidth, $targetHeight);
            ob_start();
            $ok = imagejpeg($flat, null, 84);
            $encodedBytes = ob_get_clean();
            imagedestroy($flat);
            if ($ok && is_string($encodedBytes) && $encodedBytes !== '') {
                $bytes = $encodedBytes;
                $outputMime = 'image/jpeg';
            }
        }

        imagedestroy($canvas);

        if ($bytes === null) {
            return [
                'bytes' => $raw,
                'mime' => $mime,
                'width' => $srcWidth,
                'height' => $srcHeight,
                'size' => strlen($raw),
            ];
        }

        return [
            'bytes' => $bytes,
            'mime' => $outputMime,
            'width' => $targetWidth,
            'height' => $targetHeight,
            'size' => strlen($bytes),
        ];
    }
}
