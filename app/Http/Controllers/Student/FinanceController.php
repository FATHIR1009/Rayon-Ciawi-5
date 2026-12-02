<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\CashPayment;
use App\Models\InfaqPayment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceController extends Controller
{
    /**
     * Show the authenticated student's cash and infaq history.
     */
    public function index(Request $request): View
    {
        $student = $request->user()->student()->firstOrFail();

        $cashPayments = $student->cashPayments()
            ->orderByDesc('academic_year')
            ->orderByDesc('week_number')
            ->orderByDesc('id')
            ->get();

        $infaqPayments = $student->infaqPayments()
            ->latest('payment_date')
            ->latest('id')
            ->get();

        $editing = $request->filled('edit')
            ? $student->infaqPayments()->pending()->find($request->integer('edit'))
            : null;

        return view('student.finance.index', [
            'student' => $student,
            'cashPayments' => $cashPayments,
            'infaqPayments' => $infaqPayments,
            'editing' => $editing,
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
