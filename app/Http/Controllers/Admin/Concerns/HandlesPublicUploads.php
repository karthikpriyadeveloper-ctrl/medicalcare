<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Services\MediaStorageService;
use Illuminate\Http\UploadedFile;

trait HandlesPublicUploads
{
    protected function replacePublicImage(?UploadedFile $file, ?string $existingPath, string $directory): ?string
    {
        if (! $file) {
            return $existingPath;
        }

        $storage = app(MediaStorageService::class);
        $newPath = $storage->storeImage($file, $directory);
        $storage->delete($existingPath);

        return $newPath;
    }

    protected function deletePublicImage(?string $path): void
    {
        app(MediaStorageService::class)->delete($path);
    }
}
