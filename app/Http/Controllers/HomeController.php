<?php

namespace App\Http\Controllers;

use App\Models\GalleryItem;
use App\Models\Position;
use App\Models\Schedule;
use App\Models\Student;
use App\Support\PicketDay;
use App\Support\PicketWeek;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Show the public portal with the real rayon data.
     */
    public function index(): View
    {
        $focusDate = PicketDay::focusDate();
        $focusDay = PicketDay::focusDay();

        $rayonDays = Schedule::query()
            ->rayon()
            ->with(['students' => fn ($query) => $query->orderBy('name')])
            ->get()
            ->sortBy(fn (Schedule $schedule) => array_search($schedule->day, Schedule::DAYS, true))
            ->groupBy('day')
            ->map(function ($schedules, string $day) {
                $date = PicketDay::nextDateForDay($day);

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

        $positions = Position::query()
            ->with(['students' => fn ($query) => $query->orderBy('name')])
            ->get()
            ->sortBy(fn (Position $position) => $positionOrder[$position->name] ?? 999)
            ->values();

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
