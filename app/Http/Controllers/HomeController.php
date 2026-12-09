<?php

namespace App\Http\Controllers;

use App\Models\GalleryItem;
use App\Models\Position;
use App\Models\Schedule;
use App\Models\Student;
use App\Support\PicketDay;
use App\Support\PicketWeek;
use Illuminate\View\View;

/**
 * Menyajikan halaman beranda publik dengan data rayon, jadwal piket, struktur pengurus, dan galeri.
 */
class HomeController extends Controller
{
    /**
     * Menampilkan portal publik beranda berisi jadwal piket fokus hari ini, daftar kamar mandi, pengurus, dan galeri kegiatan.
     */
    public function index(): View
    {
        // Tentukan tanggal dan hari fokus yang dipakai untuk menandai jadwal piket.
        $focusDate = PicketDay::focusDate();
        $focusDay = PicketDay::focusDay();

        // Muat jadwal rayon beserta siswanya (eager loading), lalu urutkan per hari dan kelompokkan.
        $rayonDays = Schedule::query()
            ->rayon()
            ->with(['students' => fn ($query) => $query->orderBy('name')])
            ->get()
            ->sortBy(fn (Schedule $schedule) => array_search($schedule->day, Schedule::DAYS, true))
            ->groupBy('day')
            ->map(function ($schedules, string $day) {
                $date = PicketDay::dateForDay($day);

                return [
                    'day' => $day,
                    'date' => $date,
                    'students' => $schedules
                        ->flatMap->students
                        ->sortBy('name')
                        ->map(fn (Student $student) => [
                            'name' => $student->name,
                            'task' => $student->pivot?->position
                                ? PicketWeek::taskFor((int) $student->pivot->position, $date ?? PicketDay::today())
                                : null,
                        ])
                        ->values(),
                ];
            })
            ->values();

        // Muat jadwal piket kamar mandi beserta siswanya lalu kelompokkan per lokasi.
        $bathroomRooms = Schedule::query()
            ->bathroom()
            ->with(['students' => fn ($query) => $query->orderBy('name')])
            ->get()
            ->sortBy(fn (Schedule $schedule) => array_search($schedule->day, Schedule::DAYS, true))
            ->groupBy('location_detail')
            ->map(fn ($schedules, $room) => [
                'room' => $room ?: 'Lingkungan rayon',
                'days' => $schedules
                    ->map(fn (Schedule $schedule) => [
                        'day' => $schedule->day,
                        'students' => $schedule->students->pluck('name'),
                    ])
                    ->values(),
            ])
            ->sortBy('room')
            ->values();

        $rayonFocus = $rayonDays->firstWhere('day', $focusDay);

        // Ambil siswa yang bertugas di kamar mandi pada hari fokus saja.
        $bathroomFocus = $bathroomRooms
            ->map(function (array $room) use ($focusDay) {
                $day = $room['days']->firstWhere('day', $focusDay);

                return [
                    'room' => $room['room'],
                    'students' => $day['students'] ?? collect(),
                ];
            })
            ->filter(fn (array $room) => $room['students']->isNotEmpty())
            ->values();

        // Susunan prioritas jabatan untuk mengurutkan struktur pengurus di halaman publik.
        $positionOrder = array_flip([
            'Ketua Rayon',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara',
            'Duta Adiwiyata',
            'Kedisiplinan - Kewargaan',
            'Duta Gizi',
            'Duta Kesehatan',
            'Kerohanian',
            'KWH - IT',
            'Peer Counselor',
        ]);

        // Muat seluruh posisi beserta anggotanya (eager loading) lalu urutkan sesuai prioritas jabatan.
        $positions = Position::query()
            ->with(['students' => fn ($query) => $query->orderBy('name')])
            ->get()
            ->sortBy(fn (Position $position) => $positionOrder[$position->name] ?? 999)
            ->values();

        // Ambil galeri kegiatan terbaru berdasarkan tanggal kegiatan.
        $galleryItems = GalleryItem::query()
            ->orderByDesc('activity_date')
            ->orderByDesc('id')
            ->get();

        return view('welcome', [
            'rayonDays' => $rayonDays,
            'bathroomRooms' => $bathroomRooms,
            'rayonFocus' => $rayonFocus,
            'bathroomFocus' => $bathroomFocus,
            'focusDate' => $focusDate,
            'focusDay' => $focusDay,
            'focusLabel' => PicketDay::label($focusDate),
            'focusWeek' => PicketWeek::weekNumber($focusDate),
            'focusWeekRange' => PicketWeek::weekRangeLabel($focusDate),
            'focusIsToday' => $focusDate->isSameDay(PicketDay::today()),
            'positions' => $positions,
            'galleryItems' => $galleryItems,
        ]);
    }
}
