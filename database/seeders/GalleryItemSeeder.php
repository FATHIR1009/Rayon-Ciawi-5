<?php

namespace Database\Seeders;

use App\Models\GalleryItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class GalleryItemSeeder extends Seeder
{
    /**
     * Seed the gallery with the sample photos bundled in the public directory.
     */
    public function run(): void
    {
        if (GalleryItem::query()->exists()) {
            return;
        }

        $samples = [
            [
                'title' => 'Kerja Bakti Rayon',
                'activity_date' => '2026-11-21',
                'description' => 'Anggota Rayon Ciawi 5 bergotong royong membersihkan area rayon dan kamar mandi bersama-sama.',
                'source' => 'images/tempat/ruang-217.jpeg',
            ],
            [
                'title' => 'Pentas Seni Rayon',
                'activity_date' => '2026-11-14',
                'description' => 'Penampilan kreatif anggota rayon pada panggung kegiatan sekolah.',
                'source' => 'images/tempat/panggung-kegiatan.jpeg',
            ],
            [
                'title' => 'Foto Bersama Kegiatan',
                'activity_date' => '2026-11-07',
                'description' => 'Dokumentasi kebersamaan seluruh anggota setelah kegiatan rayon selesai.',
                'source' => 'images/tempat/gedung-utama.jpeg',
            ],
        ];

        foreach ($samples as $sample) {
            $path = 'gallery/'.basename($sample['source']);

            if (is_file(public_path($sample['source'])) && ! Storage::disk('public')->exists($path)) {
                Storage::disk('public')->put($path, file_get_contents(public_path($sample['source'])));
            }

            GalleryItem::create([
                'title' => $sample['title'],
                'activity_date' => $sample['activity_date'],
                'description' => $sample['description'],
                'image_path' => $path,
            ]);
        }
    }
}
