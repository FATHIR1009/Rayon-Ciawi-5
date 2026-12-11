@extends('layouts.dashboard')

@section('title', 'Keuangan')
@section('heading', 'Keuangan Rayon')
@section('subheading', 'Pantau data kas dan infaq (hanya lihat)')

@section('content')
    @php
        // Kolom rekap mengikuti jenis laporan yang dipilih.
        $recapColumns = [
            ['label' => 'NIS', 'data' => 'nis'],
            ['label' => 'Nama', 'data' => 'name'],
            ['label' => 'Kelas', 'data' => 'class'],
            ['label' => 'Jabatan', 'data' => 'position_name', 'orderable' => false],
        ];

        if ($filters['type'] !== 'infaq') {
            $recapColumns = array_merge($recapColumns, [
                ['label' => 'Kas Lunas', 'data' => 'cash_paid_label', 'orderable' => false],
                ['label' => 'Tunggakan', 'data' => 'cash_unpaid_label', 'orderable' => false],
                ['label' => 'Minggu Lunas', 'data' => 'weeks_paid_label', 'orderable' => false],
            ]);
        }

        if ($filters['type'] !== 'kas') {
            $recapColumns = array_merge($recapColumns, [
                ['label' => 'Infaq Berbagi', 'data' => 'infaq_berbagi_label', 'orderable' => false],
                ['label' => 'Infaq Masjid', 'data' => 'infaq_masjid_label', 'orderable' => false],
                ['label' => 'Total Infaq', 'data' => 'infaq_total_label', 'orderable' => false],
            ]);
        }
    @endphp

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        @include('layouts.partials.stat-card', [
            'label' => 'Kas Masuk',
            'value' => 'Rp ' . number_format($totals['cash_paid'], 0, ',', '.'),
            'hint' => 'Pembayaran berstatus lunas',
            'tone' => 'green',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Tunggakan Kas',
            'value' => 'Rp ' . number_format($totals['cash_unpaid'], 0, ',', '.'),
            'hint' => 'Catatan belum dibayar',
            'tone' => 'red',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Total Infaq',
            'value' => 'Rp ' . number_format($totals['infaq'], 0, ',', '.'),
            'hint' => 'Infaq pagi berbagi & masjid',
            'tone' => 'orange',
        ])
    </div>

    <div class="mt-6 rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
        <div class="border-b border-[#E2E8F0] px-6 py-4">
            <form method="GET" action="{{ route('admin.finance.index') }}" class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <div>
                    <label for="from" class="mb-1.5 block text-[11px] font-bold text-[#1E2B49]">Dari Tanggal</label>
                    <input type="date" id="from" name="from" value="{{ $filters['from'] }}"
                    class="h-[38px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[12px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                </div>
                <div>
                    <label for="to" class="mb-1.5 block text-[11px] font-bold text-[#1E2B49]">Sampai Tanggal</label>
                    <input type="date" id="to" name="to" value="{{ $filters['to'] }}"
                    class="h-[38px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[12px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                </div>
                <div>
                    <label for="class" class="mb-1.5 block text-[11px] font-bold text-[#1E2B49]">Kelas</label>
                    <select id="class" name="class"
                            class="h-[38px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[12px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                        <option value="">Semua kelas</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class }}" @selected($filters['class'] === $class)>{{ $class }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="type" class="mb-1.5 block text-[11px] font-bold text-[#1E2B49]">Jenis Laporan</label>
                    <select id="type" name="type"
                            class="h-[38px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[12px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                        <option value="all" @selected($filters['type'] === 'all')>Semua</option>
                        <option value="kas" @selected($filters['type'] === 'kas')>Kas</option>
                        <option value="infaq" @selected($filters['type'] === 'infaq')>Infaq</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="h-[38px] flex-1 rounded-lg bg-[#304970] px-4 text-[12px] font-bold text-white transition hover:bg-[#1E2B49]">Terapkan</button>
                    <button type="submit" formaction="{{ route('admin.finance.export-pdf') }}"
                            class="h-[38px] flex-1 rounded-lg bg-[#E8863A] px-4 text-[12px] font-bold text-white transition hover:bg-[#d9772e]">Ekspor PDF</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Rekap Tunggakan --}}
    <div class="mt-6 overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-4">
            <div>
                <h2 class="text-[14px] font-bold text-[#1E2B49]">Rekap Tunggakan per Siswa</h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">Akumulasi kas dan infaq pada periode terpilih</p>
            </div>
            <span class="rounded-md bg-[#EF4444]/10 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wide text-[#EF4444]">
                {{ $unpaidStudents }} siswa menunggak
            </span>
        </div>

        <div class="border-t border-[#E2E8F0]">
            <x-data-table
                id="admin-finance-recap-table"
                :url="route('admin.finance.data.recap')"
                :filters="$filters"
                :columns="$recapColumns"
                :page-length="10"
                class="min-w-[820px]"
            />
        </div>
    </div>

    {{-- Kas --}}
    @if ($showCash)
    <div class="mt-6 overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-4">
            <div>
                <h2 class="text-[14px] font-bold text-[#1E2B49]">Riwayat Kas Mingguan</h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">Transaksi kas pada periode terpilih</p>
            </div>
            <span class="rounded-md bg-[#304970]/10 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wide text-[#304970]">Hanya Lihat</span>
        </div>

        <div class="border-t border-[#E2E8F0]">
            <x-data-table
                id="admin-finance-cash-table"
                :url="route('admin.finance.data.cash')"
                :filters="$filters"
                :columns="[
                    ['label' => 'Siswa', 'data' => 'student_cell', 'orderable' => false],
                    ['label' => 'Minggu', 'data' => 'week_label', 'orderable' => false],
                    ['label' => 'Tanggal', 'data' => 'payment_date_label', 'orderable' => false],
                    ['label' => 'Jumlah', 'data' => 'amount_label', 'orderable' => false],
                    ['label' => 'Status', 'data' => 'status_badge', 'orderable' => false],
                    ['label' => 'Dicatat Oleh', 'data' => 'recorded_by_name', 'orderable' => false],
                ]"
                :page-length="10"
                class="min-w-[760px]"
            />
        </div>
    </div>
    @endif

    {{-- Infaq --}}
    @if ($showInfaq)
    <div class="mt-6 overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-4">
            <div>
                <h2 class="text-[14px] font-bold text-[#1E2B49]">Riwayat Infaq Jumat</h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">Transaksi infaq pada periode terpilih</p>
            </div>
            <span class="rounded-md bg-[#304970]/10 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wide text-[#304970]">Hanya Lihat</span>
        </div>

        <div class="border-t border-[#E2E8F0]">
            <x-data-table
                id="admin-finance-infaq-table"
                :url="route('admin.finance.data.infaq')"
                :filters="$filters"
                :columns="[
                    ['label' => 'Siswa', 'data' => 'student_cell', 'orderable' => false],
                    ['label' => 'Tanggal', 'data' => 'payment_date_label', 'orderable' => false],
                    ['label' => 'Pagi Berbagi', 'data' => 'amount_berbagi_label', 'orderable' => false],
                    ['label' => 'Infaq Masjid', 'data' => 'amount_masjid_label', 'orderable' => false],
                    ['label' => 'Total', 'data' => 'amount_total_label', 'orderable' => false],
                    ['label' => 'Status', 'data' => 'status_badge', 'orderable' => false],
                    ['label' => 'Dicatat Oleh', 'data' => 'recorded_by_name', 'orderable' => false],
                ]"
                :page-length="10"
                class="min-w-[760px]"
            />
        </div>
    </div>
    @endif
@endsection
