<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreGalleryItemRequest;
use App\Http\Requests\Admin\UpdateGalleryItemRequest;
use App\Models\GalleryItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class GalleryController extends Controller
{
    /**
     * Display the gallery items ordered from the newest activity.
     */
    public function index(): View
    {
        $items = GalleryItem::query()
            ->orderByDesc('activity_date')
            ->orderByDesc('id')
            ->paginate(9);

        return view('admin.galleries.index', [
            'items' => $items,
        ]);
    }

    /**
     * Show the form for creating a new gallery item.
     */
    public function create(): View
    {
        return view('admin.galleries.create');
    }

    /**
     * Store a new gallery item together with its photo.
     */
    public function store(StoreGalleryItemRequest $request): RedirectResponse
    {
        $data = $request->validated();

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
     * Show the form for editing the given gallery item.
     */
    public function edit(GalleryItem $gallery): View
    {
        return view('admin.galleries.edit', [
            'item' => $gallery,
        ]);
    }

    /**
     * Update the given gallery item, replacing the photo when a new one is uploaded.
     */
    public function update(UpdateGalleryItemRequest $request, GalleryItem $gallery): RedirectResponse
    {
        $data = $request->validated();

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
     * Remove the given gallery item and its stored photo.
     */
    public function destroy(GalleryItem $gallery): RedirectResponse
    {
        Storage::disk('public')->delete($gallery->image_path);

        $gallery->delete();

        return redirect()
            ->route('admin.galleries.index')
            ->with('status', 'Foto kegiatan berhasil dihapus.');
    }
}
