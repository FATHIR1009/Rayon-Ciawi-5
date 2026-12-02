<?php

namespace App\Http\Controllers\Treasurer;

use App\Exports\FinanceReportExport;
use App\Http\Controllers\Controller;
use App\Models\CashPayment;
use App\Models\InfaqPayment;
use App\Models\Student;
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
        $filters = $this->filters($request);

        $students = $this->reportQuery($filters)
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
        $filters = $this->filters($request);

        $students = $this->reportQuery($filters)->get();

        $filename = 'rekap-keuangan-'.$filters['from'].'-sd-'.$filters['to'].'.xlsx';

        return (new FinanceReportExport($students, $filters['type']))->download($filename);
    }

    /**
     * Normalize the request filters.
     *
     * @return array{from: string, to: string, class: string, type: string, q: string}
     */
    private function filters(Request $request): array
    {
        $types = [
            FinanceReportExport::TYPE_ALL,
            FinanceReportExport::TYPE_KAS,
            FinanceReportExport::TYPE_INFAQ,
        ];

        $type = (string) $request->query('type', FinanceReportExport::TYPE_ALL);

        if (! in_array($type, $types, true)) {
            $type = FinanceReportExport::TYPE_ALL;
        }

        return [
            'from' => $request->filled('from')
                ? (string) $request->query('from')
                : now()->startOfMonth()->toDateString(),
            'to' => $request->filled('to')
                ? (string) $request->query('to')
                : now()->toDateString(),
            'class' => trim((string) $request->query('class')),
            'type' => $type,
            'q' => trim((string) $request->query('q')),
        ];
    }

    /**
     * Build the per-student recap query.
     *
     * @param  array{from: string, to: string, class: string, type: string, q: string}  $filters
     */
    private function reportQuery(array $filters): Builder
    {
        $from = $filters['from'];
        $to = $filters['to'];

        return Student::query()
            ->with('position')
            ->when($filters['class'] !== '', fn (Builder $query) => $query
                ->where('class', $filters['class']))
            ->when($filters['q'] !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($filters) {
                $term = '%'.$filters['q'].'%';

                $query->where('name', 'like', $term)
                    ->orWhere('nis', 'like', $term);
            }))
            ->withSum([
                'cashPayments as cash_paid' => fn (Builder $query) => $query
                    ->where('status', CashPayment::STATUS_PAID)
                    ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to),
            ], 'amount')
            ->withSum([
                'cashPayments as cash_unpaid' => fn (Builder $query) => $query
                    ->where('status', CashPayment::STATUS_UNPAID)
                    ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to),
            ], 'amount')
            ->withCount([
                'cashPayments as weeks_paid' => fn (Builder $query) => $query
                    ->where('status', CashPayment::STATUS_PAID)
                    ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to),
            ])
            ->withSum([
                'infaqPayments as infaq_berbagi' => fn (Builder $query) => $query
                    ->where('status', InfaqPayment::STATUS_VERIFIED)
                    ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to),
            ], 'amount_berbagi')
            ->withSum([
                'infaqPayments as infaq_masjid' => fn (Builder $query) => $query
                    ->where('status', InfaqPayment::STATUS_VERIFIED)
                    ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to),
            ], 'amount_masjid')
            ->orderBy('name');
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
