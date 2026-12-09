<?php

namespace App\Http\Controllers\Secretary;

use App\Http\Controllers\Controller;
use App\Models\Position;
use App\Models\Schedule;
use App\Models\Student;
use App\Support\PicketDay;
use Illuminate\View\View;

/**
 * Menyajikan ringkasan data organisasi dan jadwal piket untuk dashboard sekretaris.
 */
class DashboardController extends Controller
{
    /**
     * Menampilkan statistik siswa, jabatan, dan jadwal piket hari ini.
     */
    public function index(): View
    {
        // Tentukan nama hari piket untuk hari ini.
        $today = PicketDay::today();
        $todayName = PicketDay::nameFor($today);

        // Ambil jadwal rayon hari ini beserta siswa yang bertugas, jika hari ini termasuk hari piket.
        $todaySchedules = $todayName
            ? Schedule::query()
                ->rayon()
                ->where('day', $todayName)
                ->with(['students' => fn ($query) => $query->orderBy('name')])
                ->orderBy('id')
                ->get()
            : collect();

        // Kumpulkan statistik ringkas untuk ditampilkan pada dashboard.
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
