<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menampilkan ringkasan dasbor untuk siswa yang sedang login.
 */
class DashboardController extends Controller
{
    /**
     * Menampilkan ringkasan dasbor siswa: pembayaran kas terbaru, total infaq
     * terverifikasi, infaq yang menunggu verifikasi, dan jadwal piket.
     */
    public function index(Request $request): View
    {
        // Ambil profil siswa beserta jabatannya untuk akun yang sedang login.
        $student = $request->user()->student()->with('position')->first();

        // Ambil lima pembayaran kas terbaru berdasarkan minggu lalu id.
        $recentCash = $student
            ? $student->cashPayments()->latest('week_number')->latest('id')->take(5)->get()
            : collect();

        // Jumlahkan nominal infaq berbagi dan infaq masjid yang sudah diverifikasi.
        $totalInfaq = $student
            ? (float) $student->infaqPayments()->verified()->sum('amount_berbagi') + (float) $student->infaqPayments()->verified()->sum('amount_masjid')
            : 0.0;

        // Hitung infaq yang masih menunggu verifikasi bendahara.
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
