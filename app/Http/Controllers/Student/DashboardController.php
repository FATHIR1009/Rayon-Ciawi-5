<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the student dashboard summary.
     */
    public function index(Request $request): View
    {
        $student = $request->user()->student()->with('position')->first();

        $recentCash = $student
            ? $student->cashPayments()->latest('week_number')->latest('id')->take(5)->get()
            : collect();

        $totalInfaq = $student
            ? (float) $student->infaqPayments()->verified()->sum('amount_berbagi') + (float) $student->infaqPayments()->verified()->sum('amount_masjid')
            : 0.0;

        $pendingInfaq = $student
            ? $student->infaqPayments()->pending()->count()
            : 0;

        $schedules = $student
            ? $student->schedules()->orderBy('day')->get()
            : collect();

        return view('student.dashboard', [
            'student' => $student,
            'recentCash' => $recentCash,
            'totalInfaq' => $totalInfaq,
            'pendingInfaq' => $pendingInfaq,
            'schedules' => $schedules,
            'scheduleGroups' => Schedule::groupedByTypeAndNearestDay($schedules),
        ]);
    }
}
