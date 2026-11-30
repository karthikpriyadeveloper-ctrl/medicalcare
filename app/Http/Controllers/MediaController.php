<?php

namespace App\Http\Controllers;

use App\Models\MediaAsset;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MediaController extends Controller
{
    public function show(Request $request, string $uuid): Response
    {
        $asset = MediaAsset::query()->where('uuid', $uuid)->firstOrFail();
        $etag = '"'.sha1($asset->uuid.'|'.($asset->updated_at?->timestamp ?? 0)).'"';

        if ($request->headers->get('If-None-Match') === $etag) {
            return response('', 304, [
                'ETag' => $etag,
                'Cache-Control' => 'public, max-age=31536000, immutable',
            ]);
        }

        $binary = base64_decode($asset->data_base64, true);
        if ($binary === false) {
            abort(404);
        }

        return response($binary, 200, [
            'Content-Type' => $asset->mime_type ?: 'application/octet-stream',
            'Content-Length' => (string) strlen($binary),
            'ETag' => $etag,
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
