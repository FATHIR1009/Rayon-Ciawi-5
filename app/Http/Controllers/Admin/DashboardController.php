<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CashPayment;
use App\Models\InfaqPayment;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

/**
 * Menyajikan ringkasan statistik keuangan dan data siswa pada dasbor admin.
 */
class DashboardController extends Controller
{
    /**
     * Menampilkan dasbor admin berisi ringkasan statistik keuangan dan siswa terbaru.
     */
    public function index(): View
    {
        // Hitung ringkasan statistik siswa dan pembayaran kas serta infaq.
        $stats = [
            'students' => Student::count(),
            'cash_paid' => (float) CashPayment::where('status', 'PAID')->sum('amount'),
            'cash_unpaid' => (float) CashPayment::where('status', 'UNPAID')->sum('amount'),
            'unpaid_count' => CashPayment::where('status', 'UNPAID')->count(),
            // Hitung siswa yang masih memiliki tagihan kas belum lunas.
            'unpaid_students' => Student::query()
                ->whereHas('cashPayments', fn (Builder $query) => $query->where('status', CashPayment::STATUS_UNPAID))
                ->count(),
            'infaq' => (float) InfaqPayment::verified()->sum('amount_berbagi') + (float) InfaqPayment::verified()->sum('amount_masjid'),
        ];

        // Ambil lima siswa terbaru beserta posisinya (eager loading).
        $recentStudents = Student::query()
            ->with('position')
            ->latest()
            ->take(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentStudents'));
    }
}
