<?php

namespace App\Http\Controllers\Secretary;

use App\Http\Controllers\Controller;
use App\Models\Position;
use App\Models\Schedule;
use App\Models\Student;
use App\Support\PicketDay;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the secretary dashboard summary.
     */
    public function index(): View
    {
        $today = PicketDay::today();
        $todayName = PicketDay::nameFor($today);

        $todaySchedules = $todayName
            ? Schedule::query()
                ->rayon()
                ->where('day', $todayName)
                ->with(['students' => fn ($query) => $query->orderBy('name')])
                ->orderBy('id')
                ->get()
            : collect();

        return view('secretary.dashboard', [
            'stats' => [
                'students' => Student::count(),
                'positions' => Position::count(),
                'rayon_schedules' => Schedule::query()->rayon()->count(),
                'bathroom_schedules' => Schedule::query()->bathroom()->count(),
                'today_students' => $todaySchedules->sum(fn (Schedule $schedule) => $schedule->students->count()),
            ],
            'today' => $today,
            'todayName' => $todayName,
            'todaySchedules' => $todaySchedules,
            'positions' => Position::query()
                ->withCount('students')
                ->orderByDesc('students_count')
                ->orderBy('name')
                ->take(6)
                ->get(),
        ]);
    }
}
