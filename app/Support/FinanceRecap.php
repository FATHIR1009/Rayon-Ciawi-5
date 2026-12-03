<?php

namespace App\Support;

use App\Exports\FinanceReportExport;
use App\Models\CashPayment;
use App\Models\InfaqPayment;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class FinanceRecap
{
    /**
     * Normalize the recap filters from the request.
     *
     * @return array{from: string, to: string, class: string, type: string, q: string}
     */
    public static function filters(Request $request): array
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
     * Build the per-student recap query with cash and infaq totals.
     *
     * @param  array{from: string, to: string, class: string, type: string, q: string}  $filters
     */
    public static function students(array $filters): Builder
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
}
