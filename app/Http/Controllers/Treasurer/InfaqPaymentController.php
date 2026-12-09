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
        $month = (string) $request->query('month', now()->format('Y-m'));

        // Pisahkan filter bulan menjadi tahun dan nomor bulan.
        [$year, $monthNumber] = array_pad(explode('-', $month), 2, null);

        $status = (string) $request->query('status', '');

        // Abaikan nilai status yang tidak dikenal agar filter kembali menampilkan semua status.
        if (! in_array($status, [InfaqPayment::STATUS_PENDING, InfaqPayment::STATUS_VERIFIED], true)) {
            $status = '';
        }

        // Terapkan filter tahun dan bulan pada query pembayaran.
        $period = function (Builder $query) use ($year, $monthNumber): void {
            if ($year && $monthNumber) {
                $query->whereYear('payment_date', (int) $year)
                    ->whereMonth('payment_date', (int) $monthNumber);
            }
        };

        // Muat riwayat infaq sesuai periode dan status yang dipilih.
        $payments = InfaqPayment::query()
            ->with(['student', 'recordedBy', 'verifiedBy'])
            ->tap($period)
            ->when($status !== '', fn (Builder $query) => $query->where('status', $status))
            ->latest('payment_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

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
            'payments' => $payments,
            'students' => Student::orderBy('name')->get(),
            'month' => $month,
            'statusFilter' => $status,
            'totals' => $totals,
        ]);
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
