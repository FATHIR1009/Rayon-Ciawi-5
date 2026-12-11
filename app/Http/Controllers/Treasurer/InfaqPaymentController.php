<?php

namespace App\Http\Controllers\Treasurer;

use App\Http\Controllers\Controller;
use App\Models\InfaqPayment;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

/**
 * Mengelola pencatatan, verifikasi, dan penghapusan pembayaran infaq siswa.
 */
class InfaqPaymentController extends Controller
{
    /**
     * Menampilkan form pencatatan infaq, antrean verifikasi, dan riwayat pembayaran.
     */
    public function index(Request $request): View
    {
        // Gunakan bulan berjalan sebagai filter default.
        $month = $this->resolveMonth($request);
        $status = $this->resolveStatus($request);

        // Terapkan filter tahun dan bulan pada query pembayaran.
        $period = fn (Builder $query) => $this->applyMonth($query, $month);

        // Hitung total infaq terverifikasi dan jumlah yang masih menunggu verifikasi.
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
            'students' => Student::orderBy('name')->get(),
            'month' => $month,
            'statusFilter' => $status,
            'totals' => $totals,
            // Filter diteruskan ke endpoint DataTables riwayat infaq.
            'filters' => [
                'month' => $month,
                'status' => $status,
            ],
        ]);
    }

    /**
     * Menyediakan riwayat infaq untuk tabel server-side.
     */
    public function data(Request $request): JsonResponse
    {
        $month = $this->resolveMonth($request);
        $status = $this->resolveStatus($request);

        $query = InfaqPayment::query()
            ->with(['student', 'recordedBy', 'verifiedBy'])
            ->tap(fn (Builder $query) => $this->applyMonth($query, $month))
            ->when($status !== '', fn (Builder $query) => $query->where('status', $status))
            ->latest('payment_date')
            ->latest('id');

        return DataTables::eloquent($query)
            ->addColumn('student_name', fn (InfaqPayment $payment): string => e($payment->student?->name ?? '-'))
            ->addColumn('payment_date_label', fn (InfaqPayment $payment): string => $payment->payment_date?->format('d/m/Y') ?? '-')
            ->addColumn('amount_berbagi_label', fn (InfaqPayment $payment): string => 'Rp '.number_format((float) $payment->amount_berbagi, 0, ',', '.'))
            ->addColumn('amount_masjid_label', fn (InfaqPayment $payment): string => 'Rp '.number_format((float) $payment->amount_masjid, 0, ',', '.'))
            ->addColumn('status_badge', fn (InfaqPayment $payment): string => view('components.status-badge', ['status' => $payment->status])->render())
            ->addColumn('recorded_by_name', fn (InfaqPayment $payment): string => e($payment->recordedBy?->username ?? '-'))
            ->addColumn('actions', fn (InfaqPayment $payment): string => view('treasurer.infaq.partials.actions', ['payment' => $payment])->render())
            ->rawColumns(['status_badge', 'actions'])
            ->toJson();
    }

    /**
     * Menentukan filter bulan (format YYYY-MM) dengan default bulan berjalan.
     */
    private function resolveMonth(Request $request): string
    {
        return (string) $request->query('month', now()->format('Y-m'));
    }

    /**
     * Menentukan filter status infaq yang dikenal.
     */
    private function resolveStatus(Request $request): string
    {
        $status = (string) $request->query('status', '');

        return in_array($status, [InfaqPayment::STATUS_PENDING, InfaqPayment::STATUS_VERIFIED], true) ? $status : '';
    }

    /**
     * Menerapkan filter tahun dan bulan pada query pembayaran.
     *
     * @param  Builder<InfaqPayment>  $query
     */
    private function applyMonth(Builder $query, string $month): void
    {
        [$year, $monthNumber] = array_pad(explode('-', $month), 2, null);

        if ($year && $monthNumber) {
            $query->whereYear('payment_date', (int) $year)
                ->whereMonth('payment_date', (int) $monthNumber);
        }
    }

    /**
     * Mencatat pembayaran infaq baru atas nama siswa.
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

        // Cegah pencatatan ganda untuk siswa dan tanggal pembayaran yang sama.
        if (InfaqPayment::query()
            ->where('student_id', $data['student_id'])
            ->whereDate('payment_date', $data['payment_date'])
            ->exists()) {
            throw ValidationException::withMessages([
                'payment_date' => 'Infaq siswa ini pada tanggal tersebut sudah tercatat. Setujui catatan yang sudah ada.',
            ]);
        }

        // Normalkan nominal opsional yang tidak diisi menjadi nol.
        $berbagi = (float) ($data['amount_berbagi'] ?? 0);
        $masjid = (float) ($data['amount_masjid'] ?? 0);

        // Minimal salah satu nominal infaq harus lebih dari nol.
        if ($berbagi <= 0 && $masjid <= 0) {
            throw ValidationException::withMessages([
                'amount_berbagi' => 'Isi minimal salah satu nominal infaq.',
            ]);
        }

        // Catat infaq langsung sebagai terverifikasi karena diinput oleh bendahara.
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
     * Memverifikasi laporan infaq yang masih menunggu dengan satu klik.
     */
    public function verify(Request $request, InfaqPayment $infaqPayment): RedirectResponse
    {
        // Hanya catat verifikasi bila status pembayaran masih menunggu.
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
     * Menghapus catatan pembayaran infaq.
     */
    public function destroy(InfaqPayment $infaqPayment): RedirectResponse
    {
        $infaqPayment->delete();

        return redirect()
            ->route('treasurer.infaq.index')
            ->with('status', 'Catatan infaq berhasil dihapus.');
    }
}
