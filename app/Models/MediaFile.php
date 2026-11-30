<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MediaFile extends Model
{
    use HasUuids;

    protected $fillable = [
        'uploaded_by',
        'original_name',
        'mime_type',
        'size',
        'is_private',
        'data',
    ];

    protected $hidden = [
        'data',
    ];

    protected function casts(): array
    {
        return [
            'is_private' => 'boolean',
            'size' => 'integer',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
