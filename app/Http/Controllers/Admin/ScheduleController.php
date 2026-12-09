<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use Illuminate\View\View;

/**
 * Menampilkan jadwal piket rayon dalam mode baca saja untuk admin.
 */
class ScheduleController extends Controller
{
    /**
     * Menampilkan jadwal piket yang dikelompokkan per hari.
     */
    public function index(): View
    {
        // Muat jadwal beserta siswanya, urutkan sesuai urutan hari, lalu kelompokkan per hari.
        $schedules = Schedule::query()
            ->with('students')
            ->get()
            ->sortBy(fn (Schedule $schedule) => array_search($schedule->day, Schedule::DAYS, true))
            ->groupBy('day');

        return view('admin.schedules.index', [
            'schedules' => $schedules,
        ]);
    }
}
