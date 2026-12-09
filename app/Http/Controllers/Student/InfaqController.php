<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\InfaqPayment;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Mengelola laporan infaq siswa: pengiriman, perubahan, dan penghapusan
 * laporan yang masih menunggu verifikasi.
 */
class InfaqController extends Controller
{
    /**
     * Menyimpan laporan infaq baru untuk siswa yang sedang login.
     */
    public function store(Request $request): RedirectResponse
    {
        $student = $this->student($request);
        $data = $this->validatePayment($request, $student);

        // Laporan baru selalu masuk sebagai pending agar diverifikasi bendahara.
        $student->infaqPayments()->create([
            'recorded_by' => $request->user()->id,
            'amount_berbagi' => (float) ($data['amount_berbagi'] ?? 0),
            'amount_masjid' => (float) ($data['amount_masjid'] ?? 0),
            'payment_date' => $data['payment_date'],
            'status' => InfaqPayment::STATUS_PENDING,
        ]);

        return redirect()
            ->route('student.finance.index')
            ->with('status', 'Infaq berhasil dikirim dan menunggu verifikasi bendahara.');
    }

    /**
     * Memperbarui laporan infaq pending milik siswa yang sedang login.
     */
    public function update(Request $request, InfaqPayment $infaqPayment): RedirectResponse
    {
        $student = $this->student($request);

        // Pastikan infaq benar milik siswa ini dan belum diverifikasi.
        $this->ensureOwnedAndPending($infaqPayment, $student);

        $data = $this->validatePayment($request, $student, $infaqPayment);

        $infaqPayment->update([
            'amount_berbagi' => (float) ($data['amount_berbagi'] ?? 0),
            'amount_masjid' => (float) ($data['amount_masjid'] ?? 0),
            'payment_date' => $data['payment_date'],
        ]);

        return redirect()
            ->route('student.finance.index')
            ->with('status', 'Infaq berhasil diperbarui.');
    }

    /**
     * Menghapus laporan infaq pending milik siswa yang sedang login.
     */
    public function destroy(Request $request, InfaqPayment $infaqPayment): RedirectResponse
    {
        $student = $this->student($request);

        // Pastikan infaq benar milik siswa ini dan belum diverifikasi.
        $this->ensureOwnedAndPending($infaqPayment, $student);

        $infaqPayment->delete();

        return redirect()
            ->route('student.finance.index')
            ->with('status', 'Infaq berhasil dihapus.');
    }

    /**
     * Mengambil profil siswa milik pengguna yang sedang login.
     */
    private function student(Request $request): Student
    {
        return $request->user()->student()->firstOrFail();
    }

    /**
     * Memastikan infaq milik siswa yang bersangkutan dan masih berstatus pending.
     */
    private function ensureOwnedAndPending(InfaqPayment $infaqPayment, Student $student): void
    {
        // Tolak akses jika infaq bukan milik siswa ini.
        abort_unless($infaqPayment->student_id === $student->id, 403, 'Infaq ini bukan milik Anda.');
        // Tolak perubahan jika infaq sudah diverifikasi.
        abort_unless($infaqPayment->isPending(), 403, 'Infaq yang sudah diverifikasi tidak dapat diubah.');
    }

    /**
     * Memvalidasi data formulir infaq.
     *
     * @return array{payment_date: string, amount_berbagi?: float, amount_masjid?: float}
     */
    private function validatePayment(Request $request, Student $student, ?InfaqPayment $infaqPayment = null): array
    {
        $data = $request->validate([
            'payment_date' => ['required', 'date'],
            'amount_berbagi' => ['nullable', 'numeric', 'min:0'],
            'amount_masjid' => ['nullable', 'numeric', 'min:0'],
        ], [
            'payment_date.required' => 'Tanggal infaq wajib diisi.',
            'payment_date.date' => 'Tanggal infaq tidak valid.',
            'amount_berbagi.numeric' => 'Nominal infaq berbagi harus berupa angka.',
            'amount_berbagi.min' => 'Nominal infaq tidak boleh negatif.',
            'amount_masjid.numeric' => 'Nominal infaq masjid harus berupa angka.',
            'amount_masjid.min' => 'Nominal infaq tidak boleh negatif.',
        ]);

        // Minimal salah satu nominal infaq harus diisi.
        if ((float) ($data['amount_berbagi'] ?? 0) <= 0 && (float) ($data['amount_masjid'] ?? 0) <= 0) {
            throw ValidationException::withMessages([
                'amount_berbagi' => 'Isi minimal salah satu nominal infaq.',
            ]);
        }

        // Cegah infaq ganda pada tanggal yang sama; saat edit, abaikan data yang sedang diubah.
        $duplicateExists = InfaqPayment::query()
            ->where('student_id', $student->id)
            ->whereDate('payment_date', $data['payment_date'])
            ->when($infaqPayment, fn ($query) => $query->whereKeyNot($infaqPayment->getKey()))
            ->exists();

        if ($duplicateExists) {
            throw ValidationException::withMessages([
                'payment_date' => 'Infaq untuk tanggal ini sudah pernah dicatat.',
            ]);
        }

        return $data;
    }
}
