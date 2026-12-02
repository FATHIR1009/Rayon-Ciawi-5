<?php

namespace App\Http\Controllers\Treasurer;

use App\Http\Controllers\Controller;
use App\Models\InfaqPayment;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InfaqPaymentController extends Controller
{
    /**
     * Display the infaq recorder, verification queue, and history.
     */
    public function index(Request $request): View
    {
        $month = (string) $request->query('month', now()->format('Y-m'));

        [$year, $monthNumber] = array_pad(explode('-', $month), 2, null);

        $status = (string) $request->query('status', '');

        if (! in_array($status, [InfaqPayment::STATUS_PENDING, InfaqPayment::STATUS_VERIFIED], true)) {
            $status = '';
        }

        $period = function (Builder $query) use ($year, $monthNumber): void {
            if ($year && $monthNumber) {
                $query->whereYear('payment_date', (int) $year)
                    ->whereMonth('payment_date', (int) $monthNumber);
            }
        };

        $payments = InfaqPayment::query()
            ->with(['student', 'recordedBy', 'verifiedBy'])
            ->tap($period)
            ->when($status !== '', fn (Builder $query) => $query->where('status', $status))
            ->latest('payment_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $totals = [
            'berbagi' => (float) InfaqPayment::query()
                ->verified()
                ->tap($period)
                ->sum('amount_berbagi'),
            'masjid' => (float) InfaqPayment::query()
                ->verified()
                ->tap($period)
                ->sum('amount_masjid'),
            'pending' => InfaqPayment::query()
                ->pending()
                ->tap($period)
                ->count(),
        ];

        return view('treasurer.infaq.index', [
            'payments' => $payments,
            'students' => Student::orderBy('name')->get(),
            'month' => $month,
            'statusFilter' => $status,
            'totals' => $totals,
        ]);
    }

    /**
     * Store a new infaq payment on behalf of a student.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'payment_date' => ['required', 'date'],
            'amount_berbagi' => ['nullable', 'numeric', 'min:0'],
            'amount_masjid' => ['nullable', 'numeric', 'min:0'],
        ], [
            'student_id.required' => 'Pilih siswa terlebih dahulu.',
            'student_id.exists' => 'Siswa yang dipilih tidak ditemukan.',
            'payment_date.required' => 'Tanggal infaq wajib diisi.',
            'payment_date.date' => 'Tanggal infaq tidak valid.',
            'amount_berbagi.numeric' => 'Nominal infaq berbagi harus berupa angka.',
            'amount_berbagi.min' => 'Nominal infaq tidak boleh negatif.',
            'amount_masjid.numeric' => 'Nominal infaq masjid harus berupa angka.',
            'amount_masjid.min' => 'Nominal infaq tidak boleh negatif.',
        ]);

        if (InfaqPayment::query()
            ->where('student_id', $data['student_id'])
            ->whereDate('payment_date', $data['payment_date'])
            ->exists()) {
            throw ValidationException::withMessages([
                'payment_date' => 'Infaq siswa ini pada tanggal tersebut sudah tercatat. Setujui catatan yang sudah ada.',
            ]);
        }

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
            'status' => InfaqPayment::STATUS_VERIFIED,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        return redirect()
            ->route('treasurer.infaq.index', ['month' => substr($data['payment_date'], 0, 7)])
            ->with('status', 'Pembayaran infaq berhasil dicatat.');
    }

    /**
     * Verify a pending infaq report with a single click.
     */
    public function verify(Request $request, InfaqPayment $infaqPayment): RedirectResponse
    {
        if ($infaqPayment->isPending()) {
            $infaqPayment->update([
                'status' => InfaqPayment::STATUS_VERIFIED,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);
        }

        return redirect()
            ->back()
            ->with('status', 'Infaq '.($infaqPayment->student?->name ?? 'siswa').' berhasil diverifikasi.');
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
