<?php

namespace App\Http\Controllers\Treasurer;

use App\Exports\FinanceReportExport;
use App\Http\Controllers\Controller;
use App\Models\CashPayment;
use App\Models\InfaqPayment;
use App\Models\Student;
use App\Support\FinanceRecap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

        // Muat data siswa beserta rekap keuangannya sesuai filter, lalu paginasi hasilnya.
        $students = FinanceRecap::students($filters)
            ->paginate(15)
            ->withQueryString();

        return view('treasurer.reports.index', [
            'students' => $students,
            'classes' => $this->classes(),
            'filters' => $filters,
            'totals' => $this->totals($filters['from'], $filters['to'], $filters['class']),
        ]);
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
