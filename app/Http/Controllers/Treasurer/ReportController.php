<?php

namespace App\Http\Controllers\Treasurer;

use App\Exports\FinanceReportExport;
use App\Http\Controllers\Controller;
use App\Models\CashPayment;
use App\Models\InfaqPayment;
use App\Models\Student;
use App\Support\FinanceRecap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Show the financial recap with filters.
     */
    public function index(Request $request): View
    {
        $filters = FinanceRecap::filters($request);

        $students = FinanceRecap::students($filters)
            ->paginate(15)
            ->withQueryString();

        return view('treasurer.reports.index', [
            'students' => $students,
            'classes' => $this->classes(),
            'filters' => $filters,
            'totals' => $this->totals($filters['from'], $filters['to'], $filters['class']),
        ]);
    }

    /**
     * Export the recap as an XLSX file.
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = FinanceRecap::filters($request);

        $students = FinanceRecap::students($filters)->get();

        $filename = 'rekap-keuangan-'.$filters['from'].'-sd-'.$filters['to'].'.xlsx';

        return (new FinanceReportExport($students, $filters['type']))->download($filename);
    }

    /**
     * Aggregate totals for the selected period.
     *
     * @return array{cash_paid: float, cash_unpaid: float, infaq_berbagi: float, infaq_masjid: float}
     */
    private function totals(string $from, string $to, string $class): array
    {
        $cashPaid = CashPayment::query()
            ->where('status', CashPayment::STATUS_PAID)
            ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)
            ->when($class !== '', fn (Builder $query) => $query
                ->whereHas('student', fn (Builder $student) => $student->where('class', $class)))
            ->sum('amount');

        $cashUnpaid = CashPayment::query()
            ->where('status', CashPayment::STATUS_UNPAID)
            ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)
            ->when($class !== '', fn (Builder $query) => $query
                ->whereHas('student', fn (Builder $student) => $student->where('class', $class)))
            ->sum('amount');

        $infaqBerbagi = InfaqPayment::query()
            ->verified()
            ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)
            ->when($class !== '', fn (Builder $query) => $query
                ->whereHas('student', fn (Builder $student) => $student->where('class', $class)))
            ->sum('amount_berbagi');

        $infaqMasjid = InfaqPayment::query()
            ->verified()
            ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)
            ->when($class !== '', fn (Builder $query) => $query
                ->whereHas('student', fn (Builder $student) => $student->where('class', $class)))
            ->sum('amount_masjid');

        return [
            'cash_paid' => (float) $cashPaid,
            'cash_unpaid' => (float) $cashUnpaid,
            'infaq_berbagi' => (float) $infaqBerbagi,
            'infaq_masjid' => (float) $infaqMasjid,
        ];
    }

    /**
     * Available classes for the filter.
     */
    private function classes(): Collection
    {
        return Student::query()->select('class')->distinct()->orderBy('class')->pluck('class');
    }
}
