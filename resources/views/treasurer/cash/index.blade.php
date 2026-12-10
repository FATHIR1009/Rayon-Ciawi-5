@extends('layouts.dashboard')

@section('title', 'Kas Mingguan')
@section('heading', 'Kas Mingguan')
@section('subheading', 'Catat pembayaran uang kas siswa per minggu')

@section('content')
    @php
        $paidStudents = $students->filter(fn ($student) => $student->current_payment?->status === \App\Models\CashPayment::STATUS_PAID);
        $unpaidStudents = $students->reject(fn ($student) => $student->current_payment?->status === \App\Models\CashPayment::STATUS_PAID);
        $collected = $paidStudents->sum(fn ($student) => (float) $student->current_payment->amount);
    @endphp

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        @include('layouts.partials.stat-card', [
            'label' => 'Sudah Lunas',
            'value' => $paidStudents->count() . ' siswa',
            'hint' => 'Minggu ke-' . $week . ' tahun ' . $academicYear,
            'tone' => 'green',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Belum Lunas',
            'value' => $unpaidStudents->count() . ' siswa',
            'hint' => 'Termasuk yang belum punya catatan',
            'tone' => 'red',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Kas Terkumpul',
            'value' => 'Rp ' . number_format($collected, 0, ',', '.'),
            'hint' => 'Minggu ke-' . $week,
            'tone' => 'navy',
        ])
    </div>

    {{-- Rekap pemasukan kas lunas dan pengeluaran kas per bulan pada tahun ajaran terpilih. --}}
    <div class="mt-6 overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] px-6 py-4">
            <div>
                <h2 class="text-[14px] font-bold text-[#1E2B49]">Rekap Pemasukan &amp; Pengeluaran</h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">Kas lunas dan pengeluaran per bulan pada tahun ajaran {{ $academicYear }}.</p>
            </div>
            <span class="rounded-lg bg-[#F1F4F8] px-3 py-1.5 text-[11px] font-bold text-[#1E2B49]">
                Saldo: Rp {{ number_format($monthlyRecap['balance'], 0, ',', '.') }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[620px] text-left text-[12px]">
                <thead>
                    <tr class="bg-[#F1F4F8] text-[10px] uppercase tracking-wide text-[#6B7C96]">
                        <th class="px-6 py-3 font-bold">Bulan</th>
                        <th class="px-6 py-3 font-bold">Pemasukan</th>
                        <th class="px-6 py-3 font-bold">Pengeluaran</th>
                        <th class="px-6 py-3 font-bold">Saldo</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($monthlyRecap['months'] as $month)
                        <tr class="border-t border-[#E2E8F0] text-[#1E2B49]">
                            <td class="px-6 py-3 font-semibold">{{ $month['label'] }}</td>
                            <td class="px-6 py-3 text-[#10B981]">Rp {{ number_format($month['income'], 0, ',', '.') }}</td>
                            <td class="px-6 py-3 text-[#EF4444]">Rp {{ number_format($month['expense'], 0, ',', '.') }}</td>
                            <td class="px-6 py-3 font-semibold">Rp {{ number_format($month['balance'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-[#E2E8F0] bg-[#F1F4F8]/60 text-[#1E2B49]">
                        <td class="px-6 py-3 font-bold">Total</td>
                        <td class="px-6 py-3 font-bold text-[#10B981]">Rp {{ number_format($monthlyRecap['income'], 0, ',', '.') }}</td>
                        <td class="px-6 py-3 font-bold text-[#EF4444]">Rp {{ number_format($monthlyRecap['expense'], 0, ',', '.') }}</td>
                        <td class="px-6 py-3 font-bold">Rp {{ number_format($monthlyRecap['balance'], 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="mt-6 rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] px-6 py-4">
            <div>
                <h2 class="text-[14px] font-bold text-[#1E2B49]">Input Pembayaran Kas</h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">Pilih siswa yang membayar, lalu simpan. Data minggu yang sama akan diperbarui.</p>
            </div>
            <form method="GET" action="{{ route('treasurer.cash.index') }}" class="flex flex-wrap items-center gap-2">
                <select name="year" class="h-[36px] rounded-lg border border-[#E2E8F0] bg-white px-2 text-[11px] font-semibold text-[#1E2B49]">
                    @foreach ($academicYears as $yearOption)
                        <option value="{{ $yearOption }}" @selected($academicYear === $yearOption)>{{ $yearOption }}</option>
                    @endforeach
                </select>
                <select name="week" class="h-[36px] rounded-lg border border-[#E2E8F0] bg-white px-2 text-[11px] font-semibold text-[#1E2B49]">
                    @for ($weekOption = 1; $weekOption <= 20; $weekOption++)
                        <option value="{{ $weekOption }}" @selected($week === $weekOption)>Minggu {{ $weekOption }}</option>
                    @endfor
                </select>
                <button type="submit" class="h-[36px] rounded-lg bg-[#304970] px-3 text-[11px] font-bold text-white transition hover:bg-[#1E2B49]">Tampilkan</button>
            </form>
        </div>

        <form method="POST" action="{{ route('treasurer.cash.store') }}" class="px-6 py-5">
            @csrf
            <input type="hidden" name="academic_year" value="{{ $academicYear }}">

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="week_number" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Minggu Ke</label>
                    <input type="number" id="week_number" name="week_number" min="1" max="52" required
                           value="{{ old('week_number', $week) }}"
                           class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                </div>

                <div>
                    <label for="payment_date" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Tanggal Bayar</label>
                    <input type="date" id="payment_date" name="payment_date" required
                           value="{{ old('payment_date', now()->toDateString()) }}"
                           class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                </div>

                <div>
                    <label for="amount" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Nominal (Rp)</label>
                    <input type="number" id="amount" name="amount" min="0" step="500" required
                           value="{{ old('amount', 5000) }}"
                           class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                </div>

                <div>
                    <label for="status" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Status</label>
                    <select id="status" name="status"
                            class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                        <option value="{{ \App\Models\CashPayment::STATUS_PAID }}" @selected(old('status', \App\Models\CashPayment::STATUS_PAID) === \App\Models\CashPayment::STATUS_PAID)>Lunas</option>
                        <option value="{{ \App\Models\CashPayment::STATUS_UNPAID }}" @selected(old('status') === \App\Models\CashPayment::STATUS_UNPAID)>Belum Lunas</option>
                    </select>
                </div>
            </div>

            <div class="mt-5">
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <label class="text-[12px] font-bold text-[#1E2B49]">Pilih Siswa</label>
                    <div class="flex gap-2">
                        <button type="button" data-select-all class="rounded-md border border-[#E2E8F0] px-2.5 py-1 text-[10px] font-semibold text-[#304970] hover:border-[#304970]">Pilih semua</button>
                        <button type="button" data-select-none class="rounded-md border border-[#E2E8F0] px-2.5 py-1 text-[10px] font-semibold text-[#6B7C96] hover:text-[#1E2B49]">Kosongkan</button>
                    </div>
                </div>

                <div class="grid max-h-[320px] grid-cols-1 gap-1 overflow-y-auto rounded-lg border border-[#E2E8F0] bg-[#F1F4F8]/50 p-2 sm:grid-cols-2">
                    @foreach ($students as $student)
                        <label class="flex cursor-pointer items-center gap-2 rounded-md px-2 py-1.5 hover:bg-white">
                            <input type="checkbox" name="student_ids[]" value="{{ $student->id }}"
                                   data-student-checkbox
                                   @checked($student->current_payment?->status !== \App\Models\CashPayment::STATUS_PAID)
                                   class="h-3.5 w-3.5 rounded border-[#E2E8F0] text-[#E8863A] focus:ring-[#E8863A]">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-[12px] font-semibold text-[#1E2B49]">{{ $student->name }}</span>
                                <span class="block text-[10px] text-[#6B7C96]">{{ $student->nis }} &middot; {{ $student->class }}</span>
                            </span>
                            @if ($student->current_payment?->status === \App\Models\CashPayment::STATUS_PAID)
                                <span class="shrink-0 rounded bg-[#10B981]/10 px-1.5 py-0.5 text-[9px] font-bold text-[#10B981]">LUNAS</span>
                            @else
                                <span class="shrink-0 rounded bg-[#EF4444]/10 px-1.5 py-0.5 text-[9px] font-bold text-[#EF4444]">BELUM</span>
                            @endif
                        </label>
                    @endforeach
                </div>
                @error('student_ids')
                    <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-5 flex justify-end">
                <button type="submit" class="rounded-lg bg-[#E8863A] px-5 py-2.5 text-[12px] font-bold text-white transition hover:bg-[#d9772e]">
                    Simpan Pembayaran
                </button>
            </div>
        </form>
    </div>

    {{-- Form pencatatan pengeluaran kas dan riwayatnya pada tahun ajaran terpilih. --}}
    <div class="mt-6 rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
        <div class="border-b border-[#E2E8F0] px-6 py-4">
            <h2 class="text-[14px] font-bold text-[#1E2B49]">Pengeluaran Kas</h2>
            <p class="mt-0.5 text-[11px] text-[#6B7C96]">Catat pengeluaran kas, misalnya pembelian alat kebersihan.</p>
        </div>

        <form method="POST" action="{{ route('treasurer.cash-expenses.store') }}" class="grid grid-cols-1 items-end gap-4 px-6 py-5 sm:grid-cols-2 lg:grid-cols-4">
            @csrf

            <div>
                <label for="title" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Keterangan</label>
                <input type="text" id="title" name="title" required maxlength="255"
                       value="{{ old('title') }}" placeholder="Contoh: Beli sapu"
                       class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                @error('title')
                    <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="expense_date" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Tanggal</label>
                <input type="date" id="expense_date" name="expense_date" required
                       value="{{ old('expense_date', now()->toDateString()) }}"
                       class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                @error('expense_date')
                    <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="expense_amount" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Nominal (Rp)</label>
                <input type="number" id="expense_amount" name="amount" min="1" step="500" required
                       value="{{ old('amount', 5000) }}"
                       class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                @error('amount')
                    <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <button type="submit" class="h-[42px] w-full rounded-lg bg-[#E8863A] px-5 text-[12px] font-bold text-white transition hover:bg-[#d9772e]">
                    Simpan Pengeluaran
                </button>
            </div>
        </form>

        <div class="overflow-x-auto border-t border-[#E2E8F0]">
            <table class="w-full min-w-[720px] text-left text-[12px]">
                <thead>
                    <tr class="bg-[#F1F4F8] text-[10px] uppercase tracking-wide text-[#6B7C96]">
                        <th class="px-6 py-3 font-bold">Tanggal</th>
                        <th class="px-6 py-3 font-bold">Keterangan</th>
                        <th class="px-6 py-3 font-bold">Nominal</th>
                        <th class="px-6 py-3 font-bold">Dicatat Oleh</th>
                        <th class="px-6 py-3 text-right font-bold">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($expenses as $expense)
                        <tr class="border-t border-[#E2E8F0] text-[#1E2B49]">
                            <td class="px-6 py-3">{{ $expense->expense_date?->format('d/m/Y') }}</td>
                            <td class="px-6 py-3 font-semibold">{{ $expense->title }}</td>
                            <td class="px-6 py-3 font-semibold text-[#EF4444]">Rp {{ number_format((float) $expense->amount, 0, ',', '.') }}</td>
                            <td class="px-6 py-3 text-[#6B7C96]">{{ $expense->recordedBy?->username ?? '-' }}</td>
                            <td class="px-6 py-3">
                                <form method="POST" action="{{ route('treasurer.cash-expenses.destroy', $expense) }}" class="flex justify-end"
                                      data-confirm-form
                                      data-confirm-title="Hapus pengeluaran kas?"
                                      data-confirm-message="Pengeluaran &quot;{{ $expense->title }}&quot; akan dihapus permanen."
                                      data-confirm-label="Ya, Hapus"
                                      data-confirm-tone="red">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-md border border-[#EF4444]/30 px-3 py-1.5 text-[11px] font-semibold text-[#EF4444] transition hover:bg-[#EF4444] hover:text-white">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr class="border-t border-[#E2E8F0]">
                            <td colspan="5" class="px-6 py-10 text-center text-[12px] text-[#6B7C96]">Belum ada pengeluaran kas pada tahun ajaran ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($expenses->hasPages())
            <div class="border-t border-[#E2E8F0] px-6 py-4">{{ $expenses->links() }}</div>
        @endif
    </div>

    <div class="mt-6 overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] px-6 py-4">
            <div>
                <h2 class="text-[14px] font-bold text-[#1E2B49]">Riwayat Pembayaran</h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">Minggu {{ $week }} &middot; {{ $academicYear }}</p>
            </div>
            <form method="GET" action="{{ route('treasurer.cash.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="year" value="{{ $academicYear }}">
                <input type="hidden" name="week" value="{{ $week }}">
                <select name="status" class="h-[36px] rounded-lg border border-[#E2E8F0] bg-white px-2 text-[11px] font-semibold text-[#1E2B49]">
                    <option value="">Semua status</option>
                    <option value="{{ \App\Models\CashPayment::STATUS_PAID }}" @selected($status === \App\Models\CashPayment::STATUS_PAID)>Lunas</option>
                    <option value="{{ \App\Models\CashPayment::STATUS_UNPAID }}" @selected($status === \App\Models\CashPayment::STATUS_UNPAID)>Belum Lunas</option>
                </select>
                <button type="submit" class="h-[36px] rounded-lg border border-[#E2E8F0] px-3 text-[11px] font-bold text-[#304970] hover:border-[#304970]">Filter</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-[12px]">
                <thead>
                    <tr class="bg-[#F1F4F8] text-[10px] uppercase tracking-wide text-[#6B7C96]">
                        <th class="px-6 py-3 font-bold">Siswa</th>
                        <th class="px-6 py-3 font-bold">Minggu</th>
                        <th class="px-6 py-3 font-bold">Tanggal</th>
                        <th class="px-6 py-3 font-bold">Nominal</th>
                        <th class="px-6 py-3 font-bold">Status</th>
                        <th class="px-6 py-3 font-bold">Dicatat Oleh</th>
                        <th class="px-6 py-3 text-right font-bold">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr class="border-t border-[#E2E8F0] text-[#1E2B49]">
                            <td class="px-6 py-3 font-semibold">{{ $payment->student?->name ?? '-' }}</td>
                            <td class="px-6 py-3">Minggu {{ $payment->week_number }}</td>
                            <td class="px-6 py-3">{{ $payment->payment_date?->format('d/m/Y') }}</td>
                            <td class="px-6 py-3 font-semibold">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                            <td class="px-6 py-3">
                                @if ($payment->status === \App\Models\CashPayment::STATUS_PAID)
                                    <span class="rounded-md bg-[#10B981]/10 px-2 py-1 text-[10px] font-bold text-[#10B981]">LUNAS</span>
                                @else
                                    <span class="rounded-md bg-[#EF4444]/10 px-2 py-1 text-[10px] font-bold text-[#EF4444]">BELUM</span>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-[#6B7C96]">{{ $payment->recordedBy?->username ?? '-' }}</td>
                            <td class="px-6 py-3">
                                <form method="POST" action="{{ route('treasurer.cash.destroy', $payment) }}" class="flex justify-end"
                                      data-confirm-form
                                      data-confirm-title="Hapus catatan kas?"
                                      data-confirm-message="Kas {{ $payment->student?->name ?? 'siswa' }} minggu ke-{{ $payment->week_number }} akan dihapus permanen."
                                      data-confirm-label="Ya, Hapus"
                                      data-confirm-tone="red">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-md border border-[#EF4444]/30 px-3 py-1.5 text-[11px] font-semibold text-[#EF4444] transition hover:bg-[#EF4444] hover:text-white">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr class="border-t border-[#E2E8F0]">
                            <td colspan="7" class="px-6 py-10 text-center text-[12px] text-[#6B7C96]">Belum ada catatan kas pada minggu ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($payments->hasPages())
            <div class="border-t border-[#E2E8F0] px-6 py-4">{{ $payments->links() }}</div>
        @endif
    </div>

    <script>
        document.querySelectorAll('[data-select-all]').forEach(function (button) {
            button.addEventListener('click', function () {
                document.querySelectorAll('[data-student-checkbox]').forEach(function (checkbox) {
                    checkbox.checked = true;
                });
            });
        });

        document.querySelectorAll('[data-select-none]').forEach(function (button) {
            button.addEventListener('click', function () {
                document.querySelectorAll('[data-student-checkbox]').forEach(function (checkbox) {
                    checkbox.checked = false;
                });
            });
        });
    </script>
@endsection
