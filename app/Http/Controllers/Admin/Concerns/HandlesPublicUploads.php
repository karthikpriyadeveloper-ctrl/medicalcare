<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

trait HandlesPublicUploads
{
    protected function replacePublicImage(?UploadedFile $file, ?string $existingPath, string $directory): ?string
    {
        if (! $file) {
            return $existingPath;
        }

        if ($existingPath && ! str_starts_with($existingPath, 'http') && Storage::disk('public')->exists($existingPath)) {
            Storage::disk('public')->delete($existingPath);
        }

        return $file->store($directory, 'public');
    }

    protected function deletePublicImage(?string $path): void
    {
        if ($path && ! str_starts_with($path, 'http') && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
