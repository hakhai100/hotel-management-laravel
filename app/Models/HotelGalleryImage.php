<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class HotelGalleryImage extends Model
{
    protected $fillable = [
        'category',
        'title',
        'image_path',
    ];

    public function getUrlAttribute(): string
    {
        if (preg_match('#^https?://#i', (string) $this->image_path)) {
            return (string) $this->image_path;
        }

        $cleanPath = ltrim((string) $this->image_path, '/');
        if (str_starts_with($cleanPath, 'storage/')) {
            return asset($cleanPath);
        }

        return Storage::disk('public')->url($cleanPath);
    }
}