<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\InfaqPayment;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class InfaqController extends Controller
{
    /**
     * Store a new infaq report for the authenticated student.
     */
    public function store(Request $request): RedirectResponse
    {
        $student = $this->student($request);
        $data = $this->validatePayment($request, $student);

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
     * Update a pending infaq report owned by the authenticated student.
     */
    public function update(Request $request, InfaqPayment $infaqPayment): RedirectResponse
    {
        $student = $this->student($request);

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
     * Delete a pending infaq report owned by the authenticated student.
     */
    public function destroy(Request $request, InfaqPayment $infaqPayment): RedirectResponse
    {
        $student = $this->student($request);

        $this->ensureOwnedAndPending($infaqPayment, $student);

        $infaqPayment->delete();

        return redirect()
            ->route('student.finance.index')
            ->with('status', 'Infaq berhasil dihapus.');
    }

    /**
     * Resolve the student profile of the authenticated user.
     */
    private function student(Request $request): Student
    {
        return $request->user()->student()->firstOrFail();
    }

    /**
     * Ensure the payment belongs to the student and is still pending.
     */
    private function ensureOwnedAndPending(InfaqPayment $infaqPayment, Student $student): void
    {
        abort_unless($infaqPayment->student_id === $student->id, 403, 'Infaq ini bukan milik Anda.');
        abort_unless($infaqPayment->isPending(), 403, 'Infaq yang sudah diverifikasi tidak dapat diubah.');
    }

    /**
     * Validate the infaq form data.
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

        if ((float) ($data['amount_berbagi'] ?? 0) <= 0 && (float) ($data['amount_masjid'] ?? 0) <= 0) {
            throw ValidationException::withMessages([
                'amount_berbagi' => 'Isi minimal salah satu nominal infaq.',
            ]);
        }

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
