<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    /**
     * Display the picket schedule in read-only mode.
     */
    public function index(): View
    {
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
