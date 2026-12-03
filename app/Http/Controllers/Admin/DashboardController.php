<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CashPayment;
use App\Models\InfaqPayment;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the admin dashboard summary.
     */
    public function index(): View
    {
        $stats = [
            'students' => Student::count(),
            'cash_paid' => (float) CashPayment::where('status', 'PAID')->sum('amount'),
            'cash_unpaid' => (float) CashPayment::where('status', 'UNPAID')->sum('amount'),
            'unpaid_count' => CashPayment::where('status', 'UNPAID')->count(),
            'unpaid_students' => Student::query()
                ->whereHas('cashPayments', fn (Builder $query) => $query->where('status', CashPayment::STATUS_UNPAID))
                ->count(),
            'infaq' => (float) InfaqPayment::verified()->sum('amount_berbagi') + (float) InfaqPayment::verified()->sum('amount_masjid'),
        ];

        $recentStudents = Student::query()
            ->with('position')
            ->latest()
            ->take(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentStudents'));
    }
}
