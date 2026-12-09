<?php

namespace App\Http\Controllers\Treasurer;

use App\Http\Controllers\Controller;
use App\Models\CashPayment;
use App\Models\Student;
use App\Support\AcademicYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Mengelola pencatatan dan riwayat pembayaran kas mingguan siswa di halaman bendahara.
 */
class CashPaymentController extends Controller
{
    /**
     * Menampilkan form pencatatan kas mingguan beserta riwayat pembayarannya.
     */
    public function index(Request $request): View
    {
        $academicYear = (string) $request->query('year', AcademicYear::current());
        $status = (string) $request->query('status', '');

        // Cari nomor minggu terakhir yang sudah memiliki catatan pada tahun ajaran ini.
        $latestWeek = (int) CashPayment::query()
            ->where('academic_year', $academicYear)
            ->max('week_number');

        // Gunakan minggu dari query string, atau minggu terakhir yang tersedia.
        $week = $request->has('week')
            ? (int) $request->query('week')
            : max($latestWeek, 1);

        // Filter riwayat pembayaran berdasarkan tahun ajaran, minggu, dan status.
        $payments = CashPayment::query()
            ->with(['student', 'recordedBy'])
            ->where('academic_year', $academicYear)
            ->when($week > 0, fn ($query) => $query->where('week_number', $week))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest('week_number')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        // Muat data siswa beserta pembayaran kasnya pada minggu terpilih.
        $students = Student::query()
            ->with(['position', 'cashPayments' => fn ($query) => $query
                ->where('academic_year', $academicYear)
                ->where('week_number', $week)])
            ->orderBy('name')
            ->get()
            ->each(function (Student $student) {
                // Simpan pembayaran minggu ini sebagai atribut sementara untuk ditampilkan di form.
                $student->current_payment = $student->cashPayments->first();
            });

        return view('treasurer.cash.index', [
            'payments' => $payments,
            'students' => $students,
            'academicYear' => $academicYear,
            'academicYears' => AcademicYear::options(4),
            'week' => $week,
            'status' => $status,
        ]);
    }

    /**
     * Menyimpan atau memperbarui pembayaran kas siswa untuk minggu yang dipilih.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'academic_year' => ['required', 'string', 'max:9'],
            'week_number' => ['required', 'integer', 'min:1', 'max:52'],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'status' => ['required', Rule::in([CashPayment::STATUS_PAID, CashPayment::STATUS_UNPAID])],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:students,id'],
        ], [
            'student_ids.required' => 'Pilih minimal satu siswa.',
            'student_ids.min' => 'Pilih minimal satu siswa.',
            'week_number.min' => 'Minggu minimal 1.',
            'week_number.max' => 'Minggu maksimal 52.',
        ]);

        // Simpan pembayaran seluruh siswa terpilih dalam satu transaksi database.
        DB::transaction(function () use ($data) {
            foreach ($data['student_ids'] as $studentId) {
                // Perbarui catatan yang sudah ada atau buat baru berdasarkan siswa, tahun ajaran, dan minggu.
                CashPayment::updateOrCreate(
                    [
                        'student_id' => $studentId,
                        'academic_year' => $data['academic_year'],
                        'week_number' => $data['week_number'],
                    ],
                    [
                        'recorded_by' => auth()->id(),
                        'amount' => $data['amount'],
                        'payment_date' => $data['payment_date'],
                        'status' => $data['status'],
                    ],
                );
            }
        });

        $count = count($data['student_ids']);

        return redirect()
            ->route('treasurer.cash.index', [
                'year' => $data['academic_year'],
                'week' => $data['week_number'],
            ])
            ->with('status', "Pembayaran kas minggu {$data['week_number']} disimpan untuk {$count} siswa.");
    }

    /**
     * Menghapus catatan pembayaran kas.
     */
    public function destroy(CashPayment $cashPayment): RedirectResponse
    {
        $cashPayment->delete();

        return redirect()
            ->route('treasurer.cash.index', [
                'year' => $cashPayment->academic_year,
                'week' => $cashPayment->week_number,
            ])
            ->with('status', 'Catatan pembayaran kas berhasil dihapus.');
    }
}
