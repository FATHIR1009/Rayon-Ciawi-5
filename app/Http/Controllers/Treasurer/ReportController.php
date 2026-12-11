<?php

namespace App\Http\Controllers\Treasurer;

use App\Exports\FinanceReportExport;
use App\Http\Controllers\Controller;
use App\Models\CashPayment;
use App\Models\InfaqPayment;
use App\Models\Student;
use App\Support\FinanceRecap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;

/**
 * Menyajikan rekap keuangan kas dan infaq siswa beserta ekspor laporannya.
 */
class ReportController extends Controller
{
    /**
     * Menampilkan rekap keuangan siswa dengan filter periode dan kelas.
     */
    public function index(Request $request): View
    {
        // Ambil filter periode dan kelas dari request.
        $filters = FinanceRecap::filters($request);

        return view('treasurer.reports.index', [
            'classes' => $this->classes(),
            'filters' => $filters,
            'totals' => $this->totals($filters['from'], $filters['to'], $filters['class']),
        ]);
    }

    /**
     * Menyediakan rekap keuangan per siswa untuk tabel server-side.
     */
    public function data(Request $request): JsonResponse
    {
        $filters = FinanceRecap::filters($request);

        return DataTables::eloquent(FinanceRecap::students($filters))
            ->addColumn('student_cell', fn (Student $student): string => '<div><p class="font-semibold">'.e($student->name).'</p><p class="text-[10px] text-[#6B7C96]">'.e($student->nis).'</p></div>')
            ->addColumn('cash_paid_label', fn (Student $student): string => 'Rp '.number_format((float) $student->cash_paid, 0, ',', '.'))
            ->addColumn('cash_unpaid_label', fn (Student $student): string => 'Rp '.number_format((float) $student->cash_unpaid, 0, ',', '.'))
            ->addColumn('weeks_paid_label', fn (Student $student): string => (int) $student->weeks_paid.' minggu')
            ->addColumn('infaq_berbagi_label', fn (Student $student): string => 'Rp '.number_format((float) $student->infaq_berbagi, 0, ',', '.'))
            ->addColumn('infaq_masjid_label', fn (Student $student): string => 'Rp '.number_format((float) $student->infaq_masjid, 0, ',', '.'))
            ->addColumn('infaq_total_label', fn (Student $student): string => 'Rp '.number_format((float) $student->infaq_berbagi + (float) $student->infaq_masjid, 0, ',', '.'))
            ->rawColumns(['student_cell'])
            ->toJson();
    }

    /**
     * Mengekspor rekap keuangan sebagai berkas XLSX.
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = FinanceRecap::filters($request);

        // Ambil seluruh siswa tanpa paginasi agar semua baris ikut diekspor.
        $students = FinanceRecap::students($filters)->get();

        // Susun nama berkas berdasarkan rentang tanggal filter.
        $filename = 'rekap-keuangan-'.$filters['from'].'-sd-'.$filters['to'].'.xlsx';

        return (new FinanceReportExport($students, $filters['type']))->download($filename);
    }

    /**
     * Menghitung total keuangan untuk periode yang dipilih.
     *
     * @return array{cash_paid: float, cash_unpaid: float, infaq_berbagi: float, infaq_masjid: float}
     */
    private function totals(string $from, string $to, string $class): array
    {
        // Total pembayaran kas lunas pada periode dan kelas terpilih.
        $cashPaid = CashPayment::query()
            ->where('status', CashPayment::STATUS_PAID)
            ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)
            ->when($class !== '', fn (Builder $query) => $query
                ->whereHas('student', fn (Builder $student) => $student->where('class', $class)))
            ->sum('amount');

        // Total pembayaran kas belum lunas pada periode dan kelas terpilih.
        $cashUnpaid = CashPayment::query()
            ->where('status', CashPayment::STATUS_UNPAID)
            ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)
            ->when($class !== '', fn (Builder $query) => $query
                ->whereHas('student', fn (Builder $student) => $student->where('class', $class)))
            ->sum('amount');

        // Total infaq berbagi yang sudah terverifikasi pada periode dan kelas terpilih.
        $infaqBerbagi = InfaqPayment::query()
            ->verified()
            ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)
            ->when($class !== '', fn (Builder $query) => $query
                ->whereHas('student', fn (Builder $student) => $student->where('class', $class)))
            ->sum('amount_berbagi');

        // Total infaq masjid yang sudah terverifikasi pada periode dan kelas terpilih.
        $infaqMasjid = InfaqPayment::query()
            ->verified()
            ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)
            ->when($class !== '', fn (Builder $query) => $query
                ->whereHas('student', fn (Builder $student) => $student->where('class', $class)))
            ->sum('amount_masjid');

        return [
            'cash_paid' => (float) $cashPaid,
            'cash_unpaid' => (float) $cashUnpaid,
            'infaq_berbagi' => (float) $infaqBerbagi,
            'infaq_masjid' => (float) $infaqMasjid,
        ];
    }

    /**
     * Mengambil daftar kelas yang tersedia untuk pilihan filter.
     */
    private function classes(): Collection
    {
        return Student::query()->select('class')->distinct()->orderBy('class')->pluck('class');
    }
}
