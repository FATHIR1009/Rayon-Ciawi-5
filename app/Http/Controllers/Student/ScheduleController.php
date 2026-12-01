<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    /**
     * Display the schedule assigned to the authenticated student.
     */
    public function index(Request $request): View
    {
        $student = $request->user()->student()->with('position')->first();

        $schedules = $student
            ? $student->schedules()
                ->get()
                ->sortBy(fn (Schedule $schedule) => array_search($schedule->day, Schedule::DAYS, true))
            : collect();

        return view('student.schedule.index', [
            'student' => $student,
            'schedules' => $schedules,
        ]);
    }
}
