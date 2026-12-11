<?php

namespace App\Http\Controllers\Treasurer;

use App\Http\Controllers\Controller;
use App\Models\CashExpense;
use App\Models\CashPayment;
use App\Models\Student;
use App\Support\AcademicYear;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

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
        $academicYear = $this->resolveAcademicYear($request);
        $status = $this->resolveStatus($request);

        // Cari nomor minggu terakhir yang sudah memiliki catatan pada tahun ajaran ini.
        $latestWeek = (int) CashPayment::query()
            ->where('academic_year', $academicYear)
            ->max('week_number');

        // Gunakan minggu dari query string, atau minggu terakhir yang tersedia.
        $week = $request->has('week')
            ? (int) $request->query('week')
            : max($latestWeek, 1);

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
            'students' => $students,
            'monthlyRecap' => $this->monthlyRecap($academicYear),
            'academicYear' => $academicYear,
            'academicYears' => AcademicYear::options(4),
            'week' => $week,
            'status' => $status,
            // Filter diteruskan ke endpoint DataTables riwayat pembayaran.
            'filters' => [
                'year' => $academicYear,
                'week' => $week,
                'status' => $status,
            ],
        ]);
    }

    /**
     * Menyediakan riwayat pembayaran kas untuk tabel server-side.
     */
    public function paymentsData(Request $request): JsonResponse
    {
        $academicYear = $this->resolveAcademicYear($request);
        $status = $this->resolveStatus($request);
        $week = max(0, $request->integer('week'));

        $query = CashPayment::query()
            ->with(['student', 'recordedBy'])
            ->where('academic_year', $academicYear)
            ->when($week > 0, fn (Builder $query) => $query->where('week_number', $week))
            ->when($status !== '', fn (Builder $query) => $query->where('status', $status))
            ->orderByDesc('week_number')
            ->orderByDesc('id');

        return DataTables::eloquent($query)
            ->addColumn('student_name', fn (CashPayment $payment): string => e($payment->student?->name ?? '-'))
            ->addColumn('payment_date_label', fn (CashPayment $payment): string => $payment->payment_date?->format('d/m/Y') ?? '-')
            ->addColumn('amount_label', fn (CashPayment $payment): string => 'Rp '.number_format((float) $payment->amount, 0, ',', '.'))
            ->addColumn('status_badge', fn (CashPayment $payment): string => view('components.status-badge', ['status' => $payment->status])->render())
            ->addColumn('recorded_by_name', fn (CashPayment $payment): string => e($payment->recordedBy?->username ?? '-'))
            ->addColumn('actions', fn (CashPayment $payment): string => view('treasurer.cash.partials.payment-actions', ['payment' => $payment])->render())
            ->rawColumns(['status_badge', 'actions'])
            ->toJson();
    }

    /**
     * Menentukan tahun ajaran dari query string, kembali ke tahun berjalan bila tidak valid.
     */
    private function resolveAcademicYear(Request $request): string
    {
        $academicYear = (string) $request->query('year', AcademicYear::current());

        // Abaikan tahun ajaran yang formatnya tidak dikenal agar rekap tetap valid.
        if (! preg_match('/^\d{4}\/\d{4}$/', $academicYear)) {
            return AcademicYear::current();
        }

        return $academicYear;
    }

    /**
     * Menentukan filter status pembayaran yang dikenal.
     */
    private function resolveStatus(Request $request): string
    {
        $status = (string) $request->query('status', '');

        return in_array($status, [CashPayment::STATUS_PAID, CashPayment::STATUS_UNPAID], true) ? $status : '';
    }

    /**
     * Menyusun rekap pemasukan dan pengeluaran kas per bulan dalam tahun ajaran.
     *
     * @return array{months: array<int, array{label: string, income: float, expense: float, balance: float}>, income: float, expense: float, balance: float}
     */
    private function monthlyRecap(string $academicYear): array
    {
        // Tahun ajaran dimulai Juli, jadi tahun awalnya diambil dari label "2026/2027".
        $startYear = (int) substr($academicYear, 0, 4);

        // Bangun dua belas bulan berurutan mulai Juli sampai Juni.
        $months = collect(range(0, 11))
            ->map(fn (int $offset) => CarbonImmutable::create($startYear, 7, 1)->addMonthsNoOverflow($offset));

        // Ambil pemasukan kas lunas dan seluruh pengeluaran pada tahun ajaran terpilih.
        $payments = CashPayment::query()
            ->where('academic_year', $academicYear)
            ->where('status', CashPayment::STATUS_PAID)
            ->get(['payment_date', 'amount']);

        $expenses = CashExpense::query()
            ->where('academic_year', $academicYear)
            ->get(['expense_date', 'amount']);

        $incomeTotal = 0.0;
        $expenseTotal = 0.0;

        // Hitung pemasukan, pengeluaran, dan saldo untuk setiap bulan.
        $rows = $months->map(function (CarbonImmutable $month) use ($payments, $expenses, &$incomeTotal, &$expenseTotal): array {
            $key = $month->format('Y-m');

            // Pemasukan diambil dari kas berstatus lunas saja.
            $income = (float) $payments
                ->filter(fn (CashPayment $payment) => $payment->payment_date?->format('Y-m') === $key)
                ->sum('amount');

            $expense = (float) $expenses
                ->filter(fn (CashExpense $expense) => $expense->expense_date?->format('Y-m') === $key)
                ->sum('amount');

            $incomeTotal += $income;
            $expenseTotal += $expense;

            return [
                'label' => $month->locale('id')->translatedFormat('F Y'),
                'income' => $income,
                'expense' => $expense,
                'balance' => $income - $expense,
            ];
        })->all();

        return [
            'months' => $rows,
            'income' => $incomeTotal,
            'expense' => $expenseTotal,
            'balance' => $incomeTotal - $expenseTotal,
        ];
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
