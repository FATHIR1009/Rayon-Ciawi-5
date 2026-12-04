<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CashPayment;
use App\Models\InfaqPayment;
use App\Models\Student;
use App\Support\FinanceRecap;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class FinanceController extends Controller
{
    /**
     * Display a read-only overview of cash and infaq payments.
     */
    public function index(Request $request): View
    {
        $filters = FinanceRecap::filters($request);

        $from = $filters['from'];
        $to = $filters['to'];
        $class = $filters['class'];

        $cashPayments = CashPayment::query()
            ->with(['student', 'recordedBy'])
            ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)
            ->when($class !== '', fn (Builder $query) => $query
                ->whereHas('student', fn (Builder $student) => $student->where('class', $class)))
            ->latest('payment_date')
            ->latest('id')
            ->paginate(10, ['*'], 'kas_page')
            ->withQueryString();

        $infaqPayments = InfaqPayment::query()
            ->with(['student', 'recordedBy'])
            ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)
            ->when($class !== '', fn (Builder $query) => $query
                ->whereHas('student', fn (Builder $student) => $student->where('class', $class)))
            ->latest('payment_date')
            ->latest('id')
            ->paginate(10, ['*'], 'infaq_page')
            ->withQueryString();

        $recap = FinanceRecap::students($filters)
            ->paginate(10, ['*'], 'rekap_page')
            ->withQueryString();

        return view('admin.finance.index', [
            'cashPayments' => $cashPayments,
            'infaqPayments' => $infaqPayments,
            'recap' => $recap,
            'classes' => Student::query()->select('class')->distinct()->orderBy('class')->pluck('class'),
            'filters' => $filters,
            'showCash' => $filters['type'] !== 'infaq',
            'showInfaq' => $filters['type'] !== 'kas',
            'totals' => [
                'cash_paid' => (float) CashPayment::query()
                    ->where('status', CashPayment::STATUS_PAID)
                    ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)
                    ->when($class !== '', fn (Builder $query) => $query
                        ->whereHas('student', fn (Builder $student) => $student->where('class', $class)))
                    ->sum('amount'),
                'cash_unpaid' => (float) CashPayment::query()
                    ->where('status', CashPayment::STATUS_UNPAID)
                    ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)
                    ->when($class !== '', fn (Builder $query) => $query
                        ->whereHas('student', fn (Builder $student) => $student->where('class', $class)))
                    ->sum('amount'),
                'infaq' => (float) InfaqPayment::query()
                    ->verified()
                    ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)
                    ->when($class !== '', fn (Builder $query) => $query
                        ->whereHas('student', fn (Builder $student) => $student->where('class', $class)))
                    ->sum('amount_berbagi') + (float) InfaqPayment::query()
                    ->verified()
                    ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)
                    ->when($class !== '', fn (Builder $query) => $query
                        ->whereHas('student', fn (Builder $student) => $student->where('class', $class)))
                    ->sum('amount_masjid'),
            ],
        ]);
    }

    /**
     * Export the per-student finance recap as a PDF file.
     */
    public function exportPdf(Request $request): Response
    {
        $filters = FinanceRecap::filters($request);

        $students = FinanceRecap::students($filters)->get();

        $filename = 'rekap-keuangan-'.$filters['from'].'-sd-'.$filters['to'].'.pdf';

        return Pdf::loadView('admin.finance.pdf', [
            'students' => $students,
            'filters' => $filters,
        ])
            ->setPaper('a4', 'landscape')
            ->download($filename);
    }
}
