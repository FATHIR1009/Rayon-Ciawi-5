<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Support\PicketWeek;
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
            ? $student->schedules()->get()
            : collect();

        return view('student.schedule.index', [
            'student' => $student,
            'scheduleGroups' => Schedule::groupedByTypeAndNearestDay($schedules),
            'currentWeek' => PicketWeek::currentWeek(),
        ]);
    }
}
