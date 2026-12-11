<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CashPayment;
use App\Models\InfaqPayment;
use App\Models\Student;
use App\Support\FinanceRecap;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

/**
 * Menyediakan laporan keuangan kas dan infaq dalam mode baca saja beserta ekspor PDF.
 */
class FinanceController extends Controller
{
    /**
     * Menampilkan ringkasan pembayaran kas dan infaq dengan filter tanggal serta kelas.
     */
    public function index(Request $request): View
    {
        $filters = FinanceRecap::filters($request);

        $from = $filters['from'];
        $to = $filters['to'];
        $class = $filters['class'];

        // Jumlah siswa dengan tunggakan pada periode terpilih, mengikuti filter rekap.
        $unpaidStudents = FinanceRecap::students($filters)
            ->get()
            ->filter(fn (Student $student) => (float) $student->cash_unpaid > 0)
            ->count();

        return view('admin.finance.index', [
            'classes' => Student::query()->select('class')->distinct()->orderBy('class')->pluck('class'),
            'filters' => $filters,
            'showCash' => $filters['type'] !== 'infaq',
            'showInfaq' => $filters['type'] !== 'kas',
            'unpaidStudents' => $unpaidStudents,
            // Hitung total kas lunas, kas belum lunas, dan infaq terverifikasi untuk filter aktif.
            'totals' => [
                'cash_paid' => (float) CashPayment::query()
                    ->where('status', CashPayment::STATUS_PAID)
                    ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)
                    ->when($class !== '', fn (Builder $query) => $query
                        ->whereHas('student', fn (Builder $student) => $student->where('class', $class)))
                    ->sum('amount'),
                'cash_unpaid' => (float) CashPayment::query()
                    ->where('status', CashPayment::STATUS_UNPAID)
                    ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)
                    ->when($class !== '', fn (Builder $query) => $query
                        ->whereHas('student', fn (Builder $student) => $student->where('class', $class)))
                    ->sum('amount'),
                'infaq' => (float) InfaqPayment::query()
                    ->verified()
                    ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)
                    ->when($class !== '', fn (Builder $query) => $query
                        ->whereHas('student', fn (Builder $student) => $student->where('class', $class)))
                    ->sum('amount_berbagi') + (float) InfaqPayment::query()
                    ->verified()
                    ->whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)
                    ->when($class !== '', fn (Builder $query) => $query
                        ->whereHas('student', fn (Builder $student) => $student->where('class', $class)))
                    ->sum('amount_masjid'),
            ],
        ]);
    }

    /**
     * Menyediakan rekap tunggakan per siswa untuk tabel server-side.
     */
    public function recapData(Request $request): JsonResponse
    {
        $filters = FinanceRecap::filters($request);

        return DataTables::eloquent(FinanceRecap::students($filters))
            ->addColumn('position_name', fn (Student $student): string => e($student->position?->name ?? '-'))
            ->addColumn('cash_paid_label', fn (Student $student): string => 'Rp '.number_format((float) $student->cash_paid, 0, ',', '.'))
            ->addColumn('cash_unpaid_label', fn (Student $student): string => '<span class="'.((float) $student->cash_unpaid > 0 ? 'font-semibold text-[#EF4444]' : 'text-[#6B7C96]').'">Rp '.number_format((float) $student->cash_unpaid, 0, ',', '.').'</span>')
            ->addColumn('weeks_paid_label', fn (Student $student): string => (int) $student->weeks_paid.' minggu')
            ->addColumn('infaq_berbagi_label', fn (Student $student): string => 'Rp '.number_format((float) $student->infaq_berbagi, 0, ',', '.'))
            ->addColumn('infaq_masjid_label', fn (Student $student): string => 'Rp '.number_format((float) $student->infaq_masjid, 0, ',', '.'))
            ->addColumn('infaq_total_label', fn (Student $student): string => 'Rp '.number_format((float) $student->infaq_berbagi + (float) $student->infaq_masjid, 0, ',', '.'))
            ->setRowClass(fn (Student $student): string => (float) $student->cash_unpaid > 0 ? 'bg-[#EF4444]/5' : '')
            ->rawColumns(['cash_unpaid_label'])
            ->toJson();
    }

    /**
     * Menyediakan riwayat kas mingguan untuk tabel server-side.
     */
    public function cashData(Request $request): JsonResponse
    {
        $filters = FinanceRecap::filters($request);

        $query = CashPayment::query()
            ->with(['student', 'recordedBy'])
            ->whereDate('payment_date', '>=', $filters['from'])
            ->whereDate('payment_date', '<=', $filters['to'])
            ->when($filters['class'] !== '', fn (Builder $query) => $query
                ->whereHas('student', fn (Builder $student) => $student->where('class', $filters['class'])))
            ->latest('payment_date')
            ->latest('id');

        return DataTables::eloquent($query)
            ->addColumn('student_cell', fn (CashPayment $payment): string => $this->studentCell($payment->student))
            ->addColumn('week_label', fn (CashPayment $payment): string => 'Minggu '.$payment->week_number)
            ->addColumn('payment_date_label', fn (CashPayment $payment): string => $payment->payment_date?->format('d/m/Y') ?? '-')
            ->addColumn('amount_label', fn (CashPayment $payment): string => 'Rp '.number_format((float) $payment->amount, 0, ',', '.'))
            ->addColumn('status_badge', fn (CashPayment $payment): string => view('components.status-badge', ['status' => $payment->status])->render())
            ->addColumn('recorded_by_name', fn (CashPayment $payment): string => e($payment->recordedBy?->username ?? '-'))
            ->rawColumns(['student_cell', 'status_badge'])
            ->toJson();
    }

    /**
     * Menyediakan riwayat infaq untuk tabel server-side.
     */
    public function infaqData(Request $request): JsonResponse
    {
        $filters = FinanceRecap::filters($request);

        $query = InfaqPayment::query()
            ->with(['student', 'recordedBy'])
            ->whereDate('payment_date', '>=', $filters['from'])
            ->whereDate('payment_date', '<=', $filters['to'])
            ->when($filters['class'] !== '', fn (Builder $query) => $query
                ->whereHas('student', fn (Builder $student) => $student->where('class', $filters['class'])))
            ->latest('payment_date')
            ->latest('id');

        return DataTables::eloquent($query)
            ->addColumn('student_cell', fn (InfaqPayment $payment): string => $this->studentCell($payment->student))
            ->addColumn('payment_date_label', fn (InfaqPayment $payment): string => $payment->payment_date?->format('d/m/Y') ?? '-')
            ->addColumn('amount_berbagi_label', fn (InfaqPayment $payment): string => 'Rp '.number_format((float) $payment->amount_berbagi, 0, ',', '.'))
            ->addColumn('amount_masjid_label', fn (InfaqPayment $payment): string => 'Rp '.number_format((float) $payment->amount_masjid, 0, ',', '.'))
            ->addColumn('amount_total_label', fn (InfaqPayment $payment): string => 'Rp '.number_format((float) $payment->amount_berbagi + (float) $payment->amount_masjid, 0, ',', '.'))
            ->addColumn('status_badge', fn (InfaqPayment $payment): string => view('components.status-badge', ['status' => $payment->status])->render())
            ->addColumn('recorded_by_name', fn (InfaqPayment $payment): string => e($payment->recordedBy?->username ?? '-'))
            ->rawColumns(['student_cell', 'status_badge'])
            ->toJson();
    }

    /**
     * Merender sel siswa berisi nama dan NIS untuk tabel riwayat.
     */
    private function studentCell(?Student $student): string
    {
        return '<div><p class="font-semibold">'.e($student?->name ?? '-').'</p><p class="text-[10px] text-[#6B7C96]">'.e($student?->nis ?? '-').'</p></div>';
    }

    /**
     * Mengekspor rekap keuangan per siswa sebagai berkas PDF.
     */
    public function exportPdf(Request $request): Response
    {
        $filters = FinanceRecap::filters($request);

        $students = FinanceRecap::students($filters)->get();

        $filename = 'rekap-keuangan-'.$filters['from'].'-sd-'.$filters['to'].'.pdf';

        return Pdf::loadView('admin.finance.pdf', [
            'students' => $students,
            'filters' => $filters,
        ])
            ->setPaper('a4', 'landscape')
            ->download($filename);
    }
}
