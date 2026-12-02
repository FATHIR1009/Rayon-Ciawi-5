<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CashPayment;
use App\Models\InfaqPayment;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceController extends Controller
{
    /**
     * Display a read-only overview of cash and infaq payments.
     */
    public function index(Request $request): View
    {
        $from = $request->filled('from')
            ? (string) $request->query('from')
            : now()->startOfMonth()->toDateString();
        $to = $request->filled('to')
            ? (string) $request->query('to')
            : now()->toDateString();
        $class = trim((string) $request->query('class'));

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

        return view('admin.finance.index', [
            'cashPayments' => $cashPayments,
            'infaqPayments' => $infaqPayments,
            'classes' => Student::query()->select('class')->distinct()->orderBy('class')->pluck('class'),
            'filters' => [
                'from' => $from,
                'to' => $to,
                'class' => $class,
            ],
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
}
