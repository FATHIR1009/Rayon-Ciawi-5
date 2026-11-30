<?php

namespace App\Http\Controllers\Treasurer;

use App\Http\Controllers\Controller;
use App\Models\CashPayment;
use App\Models\InfaqPayment;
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
            'infaq' => (float) InfaqPayment::sum('amount_berbagi') + (float) InfaqPayment::sum('amount_masjid'),
        ];

        $recentPayments = CashPayment::query()
            ->with(['student', 'recordedBy'])
            ->latest('payment_date')
            ->latest('id')
            ->take(5)
            ->get();

        return view('treasurer.dashboard', compact('stats', 'recentPayments'));
    }
}
