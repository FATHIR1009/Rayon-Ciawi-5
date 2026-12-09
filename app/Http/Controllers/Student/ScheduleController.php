<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Support\PicketWeek;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menampilkan jadwal piket yang dimiliki siswa yang sedang login.
 */
class ScheduleController extends Controller
{
    /**
     * Menampilkan jadwal yang ditugaskan kepada siswa yang sedang login.
     */
    public function index(Request $request): View
    {
        // Ambil profil siswa beserta jabatannya untuk akun yang sedang login.
        $student = $request->user()->student()->with('position')->first();

        // Ambil seluruh jadwal milik siswa, atau koleksi kosong bila belum ada profil.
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
