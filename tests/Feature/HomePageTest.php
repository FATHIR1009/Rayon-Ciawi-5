<?php

namespace Tests\Feature;

use App\Models\GalleryItem;
use App\Models\Position;
use App\Models\Schedule;
use App\Models\Student;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_shows_real_rayon_and_bathroom_schedules(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-07 09:00', 'Asia/Jakarta'));

        $senin = Student::factory()->create(['name' => 'Kiran Nanda Malika Putri']);
        $selasa = Student::factory()->create(['name' => 'Muhammad Nadil Annafis']);

        $rayon = Schedule::factory()->rayon()->create(['day' => 'Senin', 'task_type' => 'Piket Rayon']);
        $rayon->students()->attach($senin->id, ['position' => 1]);

        $bathroom = Schedule::factory()->bathroom()->create([
            'day' => 'Selasa',
            'task_type' => 'Piket WC',
            'location_detail' => 'WC PUTRI PAJAJARAN 1 LANTAI 4 PINTU 5',
        ]);
        $bathroom->students()->attach($selasa->id);

        $this->get('/')
            ->assertOk()
            ->assertSee('Piket Hari Ini')
            ->assertSee('Senin, 7 Desember 2026')
            ->assertSee('Minggu ke-1 dari 4')
            ->assertSee('7–11 Desember 2026')
            ->assertSee('Kiran Nanda Malika Putri')
            ->assertSee('Muhammad Nadil Annafis')
            ->assertSee('WC PUTRI PAJAJARAN 1 LANTAI 4 PINTU 5')
            ->assertSee('Lihat jadwal lengkap')
            ->assertDontSee('Arya, dika, Garizah')
            ->assertDontSee('Dedi, Fahri');
    }

    public function test_home_page_focuses_on_the_next_picket_during_the_weekend(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-06 09:00', 'Asia/Jakarta'));

        $senin = Student::factory()->create(['name' => 'Kiran Nanda Malika Putri']);
        $rayon = Schedule::factory()->rayon()->create(['day' => 'Senin', 'task_type' => 'Piket Rayon']);
        $rayon->students()->attach($senin->id, ['position' => 1]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Piket Berikutnya')
            ->assertSee('Senin, 7 Desember 2026')
            ->assertSee('Kiran Nanda Malika Putri');
    }

    public function test_home_page_shows_real_positions_without_dummy_names(): void
    {
        $position = Position::factory()->create(['name' => 'Ketua Rayon']);
        Student::factory()->create([
            'name' => 'Kiran Nanda Malika Putri',
            'position_id' => $position->id,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Ketua Rayon')
            ->assertSee('Kiran Nanda Malika Putri')
            ->assertDontSee('Kedutaan Gizi')
            ->assertDontSee('Nama Belum Diisi');
    }

    public function test_home_page_shows_gallery_items_with_details(): void
    {
        GalleryItem::factory()->create([
            'title' => 'Kerja Bakti Rayon',
            'activity_date' => '2026-11-21',
            'description' => 'Anggota bergotong royong membersihkan area rayon.',
            'image_path' => 'gallery/kerja-bakti.jpg',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Galeri Kegiatan')
            ->assertSee('Kerja Bakti Rayon')
            ->assertSee('21 November 2026')
            ->assertSee('Anggota bergotong royong membersihkan area rayon.')
            ->assertDontSee('Data Tempat');
    }

    public function test_home_page_handles_an_empty_database(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Belum ada jadwal rayon.')
            ->assertSee('Belum ada jadwal kamar mandi.')
            ->assertSee('Data struktur organisasi belum tersedia.')
            ->assertSee('Belum ada foto kegiatan.')
            ->assertDontSee('Data Tempat');
    }
}
