<?php

namespace App\Http\Controllers\Treasurer;

use App\Http\Controllers\Controller;
use App\Models\InfaqPayment;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InfaqPaymentController extends Controller
{
    /**
     * Display the infaq recorder and history.
     */
    public function index(Request $request): View
    {
        $month = (string) $request->query('month', now()->format('Y-m'));

        [$year, $monthNumber] = array_pad(explode('-', $month), 2, null);

        $payments = InfaqPayment::query()
            ->with(['student', 'recordedBy'])
            ->when($year && $monthNumber, function ($query) use ($year, $monthNumber) {
                $query->whereYear('payment_date', (int) $year)
                    ->whereMonth('payment_date', (int) $monthNumber);
            })
            ->latest('payment_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('treasurer.infaq.index', [
            'payments' => $payments,
            'students' => Student::orderBy('name')->get(),
            'month' => $month,
            'totals' => [
                'berbagi' => (float) InfaqPayment::query()
                    ->when($year && $monthNumber, fn ($query) => $query
                        ->whereYear('payment_date', (int) $year)
                        ->whereMonth('payment_date', (int) $monthNumber))
                    ->sum('amount_berbagi'),
                'masjid' => (float) InfaqPayment::query()
                    ->when($year && $monthNumber, fn ($query) => $query
                        ->whereYear('payment_date', (int) $year)
                        ->whereMonth('payment_date', (int) $monthNumber))
                    ->sum('amount_masjid'),
            ],
        ]);
    }

    /**
     * Store a new infaq payment.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'payment_date' => ['required', 'date'],
            'amount_berbagi' => ['nullable', 'numeric', 'min:0'],
            'amount_masjid' => ['nullable', 'numeric', 'min:0'],
        ]);

        $berbagi = (float) ($data['amount_berbagi'] ?? 0);
        $masjid = (float) ($data['amount_masjid'] ?? 0);

        if ($berbagi <= 0 && $masjid <= 0) {
            throw ValidationException::withMessages([
                'amount_berbagi' => 'Isi minimal salah satu nominal infaq.',
            ]);
        }

        InfaqPayment::create([
            'student_id' => $data['student_id'],
            'recorded_by' => auth()->id(),
            'amount_berbagi' => $berbagi,
            'amount_masjid' => $masjid,
            'payment_date' => $data['payment_date'],
        ]);

        return redirect()
            ->route('treasurer.infaq.index', ['month' => substr($data['payment_date'], 0, 7)])
            ->with('status', 'Pembayaran infaq berhasil dicatat.');
    }

    /**
     * Remove an infaq payment record.
     */
    public function destroy(InfaqPayment $infaqPayment): RedirectResponse
    {
        $infaqPayment->delete();

        return redirect()
            ->route('treasurer.infaq.index')
            ->with('status', 'Catatan infaq berhasil dihapus.');
    }
}
