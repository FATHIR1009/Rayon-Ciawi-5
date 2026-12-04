<?php

namespace App\Http\Controllers\Duta;

use App\Http\Controllers\Controller;
use App\Models\PicketAttendance;
use App\Models\Schedule;
use App\Support\PicketDay;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the cleanliness ambassador dashboard summary.
     */
    public function index(): View
    {
        $today = PicketDay::today();
        $todayName = PicketDay::nameFor($today);

        $schedules = $todayName
            ? Schedule::query()
                ->rayon()
                ->where('day', $todayName)
                ->with('students')
                ->orderBy('id')
                ->get()
            : collect();

        $attendances = PicketAttendance::query()
            ->whereDate('report_date', $today->toDateString())
            ->get();

        $history = PicketAttendance::query()
            ->selectRaw('report_date, COUNT(*) as total, SUM(CASE WHEN is_present = 1 THEN 1 ELSE 0 END) as present')
            ->groupBy('report_date')
            ->orderByDesc('report_date')
            ->limit(5)
            ->get();

        return view('duta.dashboard', [
            'today' => $today,
            'todayName' => $todayName,
            'schedules' => $schedules,
            'totalStudents' => $schedules->sum(fn (Schedule $schedule) => $schedule->students->count()),
            'presentStudents' => $attendances->where('is_present', true)->count(),
            'hasReport' => $attendances->isNotEmpty(),
            'history' => $history,
        ]);
    }
}
