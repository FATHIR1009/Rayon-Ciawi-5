<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\CashPayment;
use App\Models\InfaqPayment;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menampilkan riwayat pembayaran kas dan infaq milik siswa yang sedang login.
 */
class FinanceController extends Controller
{
    /**
     * Menampilkan riwayat pembayaran kas dan infaq siswa yang sedang login
     * beserta ringkasan totalnya.
     */
    public function index(Request $request): View
    {
        $student = $request->user()->student()->firstOrFail();

        // Urutkan pembayaran kas dari tahun ajaran dan minggu terbaru.
        $cashPayments = $student->cashPayments()
            ->orderByDesc('academic_year')
            ->orderByDesc('week_number')
            ->orderByDesc('id')
            ->get();

        // Urutkan pembayaran infaq dari tanggal dan id terbaru.
        $infaqPayments = $student->infaqPayments()
            ->latest('payment_date')
            ->latest('id')
            ->get();

        // Hanya infaq berstatus pending milik siswa ini yang boleh diedit.
        $editing = $request->filled('edit')
            ? $student->infaqPayments()->pending()->find($request->integer('edit'))
            : null;

        return view('student.finance.index', [
            'student' => $student,
            'cashPayments' => $cashPayments,
            'infaqPayments' => $infaqPayments,
            'editing' => $editing,
            // Ringkas total pembayaran berdasarkan statusnya masing-masing.
            'totals' => [
                'cash_paid' => (float) $cashPayments
                    ->where('status', CashPayment::STATUS_PAID)
                    ->sum('amount'),
                'cash_unpaid' => (float) $cashPayments
                    ->where('status', CashPayment::STATUS_UNPAID)
                    ->sum('amount'),
                'infaq_verified' => (float) $infaqPayments
                    ->where('status', InfaqPayment::STATUS_VERIFIED)
                    ->sum(fn (InfaqPayment $payment) => (float) $payment->amount_berbagi + (float) $payment->amount_masjid),
                'infaq_pending' => $infaqPayments
                    ->where('status', InfaqPayment::STATUS_PENDING)
                    ->count(),
            ],
        ]);
    }
}
