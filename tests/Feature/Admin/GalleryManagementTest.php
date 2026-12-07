<?php

namespace Tests\Feature\Admin;

use App\Models\GalleryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GalleryManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    public function test_admin_can_view_gallery_items(): void
    {
        $item = GalleryItem::factory()->create([
            'title' => 'Kerja Bakti Rayon',
            'description' => 'Membersihkan area rayon bersama.',
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.galleries.index'))
            ->assertOk()
            ->assertSee('Kerja Bakti Rayon')
            ->assertSee('Membersihkan area rayon bersama.');
    }

    public function test_admin_can_view_gallery_forms(): void
    {
        $item = GalleryItem::factory()->create();

        $this->actingAs($this->admin())
            ->get(route('admin.galleries.create'))
            ->assertOk()
            ->assertSee('Tambah Foto Galeri');

        $this->actingAs($this->admin())
            ->get(route('admin.galleries.edit', $item))
            ->assertOk()
            ->assertSee('Edit Foto Galeri');
    }

    public function test_admin_can_add_a_gallery_item_with_photo(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->admin())->post(route('admin.galleries.store'), [
            'title' => 'Pentas Seni Rayon',
            'activity_date' => '2026-11-14',
            'description' => 'Penampilan kreatif anggota rayon.',
            'image' => UploadedFile::fake()->image('pentas-seni.jpg', 800, 600),
        ]);

        $response->assertRedirect(route('admin.galleries.index'));

        $item = GalleryItem::query()->firstOrFail();

        $this->assertSame('Pentas Seni Rayon', $item->title);
        $this->assertSame('2026-11-14', $item->activity_date->format('Y-m-d'));
        $this->assertSame('Penampilan kreatif anggota rayon.', $item->description);
        Storage::disk('public')->assertExists($item->image_path);
    }

    public function test_gallery_item_requires_all_fields_and_a_valid_image(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->post(route('admin.galleries.store'), [])
            ->assertSessionHasErrors(['title', 'activity_date', 'description', 'image']);

        $this->actingAs($this->admin())
            ->post(route('admin.galleries.store'), [
                'title' => 'Kegiatan',
                'activity_date' => '2026-11-14',
                'description' => 'Deskripsi kegiatan.',
                'image' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('image');
    }

    public function test_admin_can_update_a_gallery_item_and_replace_the_photo(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('gallery/old.jpg', 'old');

        $item = GalleryItem::factory()->create([
            'title' => 'Judul Lama',
            'image_path' => 'gallery/old.jpg',
        ]);

        $response = $this->actingAs($this->admin())->put(route('admin.galleries.update', $item), [
            'title' => 'Judul Baru',
            'activity_date' => '2026-12-01',
            'description' => 'Deskripsi terbaru kegiatan.',
            'image' => UploadedFile::fake()->image('baru.jpg', 800, 600),
        ]);

        $response->assertRedirect(route('admin.galleries.index'));

        $item->refresh();

        $this->assertSame('Judul Baru', $item->title);
        $this->assertSame('2026-12-01', $item->activity_date->format('Y-m-d'));
        $this->assertSame('Deskripsi terbaru kegiatan.', $item->description);
        $this->assertNotSame('gallery/old.jpg', $item->image_path);
        Storage::disk('public')->assertMissing('gallery/old.jpg');
        Storage::disk('public')->assertExists($item->image_path);
    }

    public function test_admin_can_update_a_gallery_item_without_changing_the_photo(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('gallery/existing.jpg', 'existing');

        $item = GalleryItem::factory()->create([
            'image_path' => 'gallery/existing.jpg',
        ]);

        $this->actingAs($this->admin())->put(route('admin.galleries.update', $item), [
            'title' => 'Judul Tanpa Ganti Foto',
            'activity_date' => '2026-12-02',
            'description' => 'Deskripsi tanpa ganti foto.',
        ])->assertRedirect(route('admin.galleries.index'));

        $item->refresh();

        $this->assertSame('Judul Tanpa Ganti Foto', $item->title);
        $this->assertSame('gallery/existing.jpg', $item->image_path);
        Storage::disk('public')->assertExists('gallery/existing.jpg');
    }

    public function test_admin_can_delete_a_gallery_item_and_its_photo(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('gallery/delete-me.jpg', 'photo');

        $item = GalleryItem::factory()->create([
            'image_path' => 'gallery/delete-me.jpg',
        ]);

        $this->actingAs($this->admin())
            ->delete(route('admin.galleries.destroy', $item))
            ->assertRedirect(route('admin.galleries.index'));

        $this->assertDatabaseMissing('gallery_items', ['id' => $item->id]);
        Storage::disk('public')->assertMissing('gallery/delete-me.jpg');
    }

    public function test_non_admin_cannot_manage_the_gallery(): void
    {
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $this->actingAs($student)
            ->get(route('admin.galleries.index'))
            ->assertForbidden();

        $this->actingAs($student)
            ->post(route('admin.galleries.store'), [])
            ->assertForbidden();
    }
}
