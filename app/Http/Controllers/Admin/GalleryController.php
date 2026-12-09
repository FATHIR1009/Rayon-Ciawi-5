<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreGalleryItemRequest;
use App\Http\Requests\Admin\UpdateGalleryItemRequest;
use App\Models\GalleryItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Mengelola data galeri foto kegiatan, mulai dari daftar, unggah, ubah, hingga hapus.
 */
class GalleryController extends Controller
{
    /**
     * Menampilkan daftar foto kegiatan diurutkan dari kegiatan terbaru.
     */
    public function index(): View
    {
        // Urutkan galeri berdasarkan tanggal kegiatan terbaru lalu bagi per halaman (pagination).
        $items = GalleryItem::query()
            ->orderByDesc('activity_date')
            ->orderByDesc('id')
            ->paginate(9);

        return view('admin.galleries.index', [
            'items' => $items,
        ]);
    }

    /**
     * Menampilkan formulir untuk menambah foto kegiatan.
     */
    public function create(): View
    {
        return view('admin.galleries.create');
    }

    /**
     * Menyimpan foto kegiatan baru bersama file gambarnya.
     */
    public function store(StoreGalleryItemRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Simpan berkas gambar ke folder gallery pada disk public.
        GalleryItem::create([
            'title' => $data['title'],
            'activity_date' => $data['activity_date'],
            'description' => $data['description'],
            'image_path' => $request->file('image')->store('gallery', 'public'),
        ]);

        return redirect()
            ->route('admin.galleries.index')
            ->with('status', 'Foto kegiatan berhasil ditambahkan.');
    }

    /**
     * Menampilkan formulir untuk mengubah foto kegiatan.
     */
    public function edit(GalleryItem $gallery): View
    {
        return view('admin.galleries.edit', [
            'item' => $gallery,
        ]);
    }

    /**
     * Memperbarui data foto kegiatan dan mengganti file gambar bila ada unggahan baru.
     */
    public function update(UpdateGalleryItemRequest $request, GalleryItem $gallery): RedirectResponse
    {
        $data = $request->validated();

        // Hapus gambar lama dari penyimpanan lalu simpan gambar pengganti.
        if ($request->hasFile('image')) {
            Storage::disk('public')->delete($gallery->image_path);

            $data['image_path'] = $request->file('image')->store('gallery', 'public');
        }

        $gallery->update([
            'title' => $data['title'],
            'activity_date' => $data['activity_date'],
            'description' => $data['description'],
            'image_path' => $data['image_path'] ?? $gallery->image_path,
        ]);

        return redirect()
            ->route('admin.galleries.index')
            ->with('status', 'Foto kegiatan berhasil diperbarui.');
    }

    /**
     * Menghapus foto kegiatan beserta file gambarnya dari penyimpanan.
     */
    public function destroy(GalleryItem $gallery): RedirectResponse
    {
        // Hapus file gambar dari penyimpanan sebelum menghapus datanya.
        Storage::disk('public')->delete($gallery->image_path);

        $gallery->delete();

        return redirect()
            ->route('admin.galleries.index')
            ->with('status', 'Foto kegiatan berhasil dihapus.');
    }
}
