<?php

namespace App\Http\Controllers\Treasurer;

use App\Http\Controllers\Controller;
use App\Models\CashPayment;
use App\Models\InfaqPayment;
use App\Models\Schedule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the treasurer dashboard summary.
     */
    public function index(): View
    {
        $stats = [
            'cash_paid' => (float) CashPayment::where('status', 'PAID')->sum('amount'),
            'cash_unpaid' => (float) CashPayment::where('status', 'UNPAID')->sum('amount'),
            'unpaid_count' => CashPayment::where('status', 'UNPAID')->count(),
            'paid_count' => CashPayment::where('status', 'PAID')->count(),
            'infaq' => (float) InfaqPayment::verified()->sum('amount_berbagi') + (float) InfaqPayment::verified()->sum('amount_masjid'),
            'infaq_pending' => InfaqPayment::pending()->count(),
        ];

        $recentPayments = CashPayment::query()
            ->with(['student', 'recordedBy'])
            ->latest('payment_date')
            ->latest('id')
            ->take(5)
            ->get();

        $student = auth()->user()?->student()->with('position')->first();
        $schedules = $student ? $student->schedules()->get() : collect();

        return view('treasurer.dashboard', [
            'stats' => $stats,
            'recentPayments' => $recentPayments,
            'chart' => $this->chartData(),
            'student' => $student,
            'scheduleGroups' => Schedule::groupedByTypeAndNearestDay($schedules),
        ]);
    }

    /**
     * Build the last six months of cash payment totals for the dashboard chart.
     *
     * @return array{labels: array<int, string>, paid: array<int, float>, unpaid: array<int, float>}
     */
    private function chartData(): array
    {
        $months = collect(range(5, 0))
            ->map(fn (int $offset) => now()->startOfMonth()->subMonths($offset));

        $payments = CashPayment::query()
            ->whereDate('payment_date', '>=', $months->first()->startOfMonth()->toDateString())
            ->whereDate('payment_date', '<=', now()->endOfMonth()->toDateString())
            ->get(['payment_date', 'amount', 'status']);

        $paid = [];
        $unpaid = [];

        foreach ($months as $month) {
            $key = $month->format('Y-m');

            $paid[] = (float) $payments
                ->filter(fn (CashPayment $payment) => $payment->payment_date?->format('Y-m') === $key
                    && $payment->status === CashPayment::STATUS_PAID)
                ->sum('amount');

            $unpaid[] = (float) $payments
                ->filter(fn (CashPayment $payment) => $payment->payment_date?->format('Y-m') === $key
                    && $payment->status === CashPayment::STATUS_UNPAID)
                ->sum('amount');
        }

        return [
            'labels' => $months->map(fn ($month) => $month->format('M Y'))->all(),
            'paid' => $paid,
            'unpaid' => $unpaid,
        ];
    }
}
