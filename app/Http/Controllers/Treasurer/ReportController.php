<?php

namespace App\Http\Controllers\Treasurer;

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

        $students = $this->reportQuery($filters['from'], $filters['to'], $filters['class'])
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
     * Export the recap as a CSV file.
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);

        $students = $this->reportQuery($filters['from'], $filters['to'], $filters['class'])->get();

        $filename = 'rekap-keuangan-'.$filters['from'].'-sd-'.$filters['to'].'.csv';

        return response()->streamDownload(function () use ($students) {
            $handle = fopen('php://output', 'w');

            // BOM agar Excel membaca karakter dengan benar.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'NIS',
                'Nama',
                'Kelas',
                'Jabatan',
                'Kas Lunas',
                'Kas Tunggakan',
                'Minggu Lunas',
                'Infaq Berbagi',
                'Infaq Masjid',
                'Total Infaq',
            ]);

            foreach ($students as $student) {
                fputcsv($handle, [
                    $student->nis,
                    $student->name,
                    $student->class,
                    $student->position?->name ?? '-',
                    (float) $student->cash_paid,
                    (float) $student->cash_unpaid,
                    (int) $student->weeks_paid,
                    (float) $student->infaq_berbagi,
                    (float) $student->infaq_masjid,
                    (float) $student->infaq_berbagi + (float) $student->infaq_masjid,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Normalize the request filters.
     *
     * @return array{from: string, to: string, class: string}
     */
    private function filters(Request $request): array
    {
        return [
            'from' => $request->filled('from')
                ? (string) $request->query('from')
                : now()->startOfMonth()->toDateString(),
            'to' => $request->filled('to')
                ? (string) $request->query('to')
                : now()->toDateString(),
            'class' => trim((string) $request->query('class')),
        ];
    }

    /**
     * Build the per-student recap query.
     */
    private function reportQuery(string $from, string $to, string $class): Builder
    {
        return Student::query()
            ->with('position')
            ->when($class !== '', fn (Builder $query) => $query->where('class', $class))
            ->withSum([
                'cashPayments as cash_paid' => fn (Builder $query) => $query
                    ->where('status', CashPayment::STATUS_PAID)
                    ->whereBetween('payment_date', [$from, $to]),
            ], 'amount')
            ->withSum([
                'cashPayments as cash_unpaid' => fn (Builder $query) => $query
                    ->where('status', CashPayment::STATUS_UNPAID)
                    ->whereBetween('payment_date', [$from, $to]),
            ], 'amount')
            ->withCount([
                'cashPayments as weeks_paid' => fn (Builder $query) => $query
                    ->where('status', CashPayment::STATUS_PAID)
                    ->whereBetween('payment_date', [$from, $to]),
            ])
            ->withSum([
                'infaqPayments as infaq_berbagi' => fn (Builder $query) => $query
                    ->whereBetween('payment_date', [$from, $to]),
            ], 'amount_berbagi')
            ->withSum([
                'infaqPayments as infaq_masjid' => fn (Builder $query) => $query
                    ->whereBetween('payment_date', [$from, $to]),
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
            ->whereBetween('payment_date', [$from, $to])
            ->when($class !== '', fn (Builder $query) => $query
                ->whereHas('student', fn (Builder $student) => $student->where('class', $class)))
            ->sum('amount');

        $cashUnpaid = CashPayment::query()
            ->where('status', CashPayment::STATUS_UNPAID)
            ->whereBetween('payment_date', [$from, $to])
            ->when($class !== '', fn (Builder $query) => $query
                ->whereHas('student', fn (Builder $student) => $student->where('class', $class)))
            ->sum('amount');

        $infaqBerbagi = InfaqPayment::query()
            ->whereBetween('payment_date', [$from, $to])
            ->when($class !== '', fn (Builder $query) => $query
                ->whereHas('student', fn (Builder $student) => $student->where('class', $class)))
            ->sum('amount_berbagi');

        $infaqMasjid = InfaqPayment::query()
            ->whereBetween('payment_date', [$from, $to])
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
