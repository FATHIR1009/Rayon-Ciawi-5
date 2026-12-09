<?php

namespace App\Http\Controllers\Duta;

use App\Http\Controllers\Controller;
use App\Models\PicketAttendance;
use App\Models\Schedule;
use App\Support\PicketDay;
use Illuminate\View\View;

/**
 * Menampilkan ringkasan dasbor duta kebersihan.
 */
class DashboardController extends Controller
{
    /**
     * Menampilkan ringkasan dasbor duta kebersihan: jadwal piket rayon hari ini,
     * daftar kehadiran hari ini, dan riwayat laporan terakhir.
     */
    public function index(): View
    {
        $today = PicketDay::today();
        $todayName = PicketDay::nameFor($today);

        // Ambil jadwal piket rayon yang berjalan pada hari ini.
        $schedules = $todayName
            ? Schedule::query()
                ->rayon()
                ->where('day', $todayName)
                ->with('students')
                ->orderBy('id')
                ->get()
            : collect();

        // Ambil seluruh kehadiran yang dilaporkan pada hari ini.
        $attendances = PicketAttendance::query()
            ->whereDate('report_date', $today->toDateString())
            ->get();

        // Rekap lima tanggal laporan terakhir beserta jumlah hadirnya.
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
