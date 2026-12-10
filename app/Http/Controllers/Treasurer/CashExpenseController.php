<?php

namespace App\Http\Controllers\Treasurer;

use App\Http\Controllers\Controller;
use App\Models\CashExpense;
use App\Support\AcademicYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Mengelola pencatatan dan penghapusan pengeluaran kas bendahara.
 */
class CashExpenseController extends Controller
{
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
