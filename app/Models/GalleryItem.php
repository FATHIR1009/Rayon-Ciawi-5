<?php

namespace App\Models;

use Database\Factories\GalleryItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Model item galeri kegiatan sekolah.
 */
class GalleryItem extends Model
{
    /** @use HasFactory<GalleryItemFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'activity_date',
        'description',
        'image_path',
    ];

    /**
     * Menentukan cast atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
        ];
    }

    /**
     * Membangun URL publik untuk gambar galeri yang tersimpan.
     */
    public function imageUrl(): string
    {
        return Storage::disk('public')->url($this->image_path);
    }
}
