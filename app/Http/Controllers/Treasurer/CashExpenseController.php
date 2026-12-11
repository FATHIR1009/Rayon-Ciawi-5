<?php

namespace App\Http\Controllers\Treasurer;

use App\Http\Controllers\Controller;
use App\Models\CashExpense;
use App\Support\AcademicYear;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Yajra\DataTables\Facades\DataTables;

/**
 * Mengelola pencatatan dan penghapusan pengeluaran kas bendahara.
 */
class CashExpenseController extends Controller
{
    /**
     * Menyediakan riwayat pengeluaran kas untuk tabel server-side.
     */
    public function expensesData(Request $request): JsonResponse
    {
        $academicYear = (string) $request->query('year', AcademicYear::current());

        // Abaikan tahun ajaran yang formatnya tidak dikenal agar data tetap valid.
        if (! preg_match('/^\d{4}\/\d{4}$/', $academicYear)) {
            $academicYear = AcademicYear::current();
        }

        $query = CashExpense::query()
            ->with('recordedBy')
            ->where('academic_year', $academicYear)
            ->orderByDesc('expense_date')
            ->orderByDesc('id');

        return DataTables::eloquent($query)
            ->addColumn('expense_date_label', fn (CashExpense $expense): string => $expense->expense_date?->format('d/m/Y') ?? '-')
            ->addColumn('amount_label', fn (CashExpense $expense): string => 'Rp '.number_format((float) $expense->amount, 0, ',', '.'))
            ->addColumn('recorded_by_name', fn (CashExpense $expense): string => e($expense->recordedBy?->username ?? '-'))
            ->addColumn('actions', fn (CashExpense $expense): string => view('treasurer.cash.partials.expense-actions', ['expense' => $expense])->render())
            ->rawColumns(['actions'])
            ->toJson();
    }

    /**
     * Menyimpan pengeluaran kas baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:1'],
            'expense_date' => ['required', 'date'],
        ], [
            'title.required' => 'Keterangan pengeluaran wajib diisi.',
            'title.max' => 'Keterangan pengeluaran maksimal 255 karakter.',
            'amount.required' => 'Nominal pengeluaran wajib diisi.',
            'amount.numeric' => 'Nominal pengeluaran harus berupa angka.',
            'amount.min' => 'Nominal pengeluaran harus lebih dari nol.',
            'expense_date.required' => 'Tanggal pengeluaran wajib diisi.',
            'expense_date.date' => 'Tanggal pengeluaran tidak valid.',
        ]);

        // Tentukan tahun ajaran dari tanggal pengeluaran agar rekap bulanan tetap konsisten.
        $academicYear = AcademicYear::forDate(Carbon::parse($data['expense_date']));

        CashExpense::create([
            'recorded_by' => $request->user()->id,
            'title' => $data['title'],
            'amount' => $data['amount'],
            'expense_date' => $data['expense_date'],
            'academic_year' => $academicYear,
        ]);

        return redirect()
            ->route('treasurer.cash.index', ['year' => $academicYear])
            ->with('status', 'Pengeluaran kas berhasil dicatat.');
    }

    /**
     * Menghapus catatan pengeluaran kas.
     */
    public function destroy(CashExpense $cashExpense): RedirectResponse
    {
        $cashExpense->delete();

        return redirect()
            ->route('treasurer.cash.index', ['year' => $cashExpense->academic_year])
            ->with('status', 'Catatan pengeluaran kas berhasil dihapus.');
    }
}
