<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MediaAsset extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'uuid',
        'directory',
        'original_name',
        'mime_type',
        'width',
        'height',
        'size_bytes',
        'data_base64',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'size_bytes' => 'integer',
        ];
    }
}
