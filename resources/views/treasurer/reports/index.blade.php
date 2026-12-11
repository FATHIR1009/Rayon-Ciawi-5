@extends('layouts.dashboard')

@section('title', 'Rekap & Laporan')
@section('heading', 'Rekap & Laporan Keuangan')
@section('subheading', 'Ringkasan kas dan infaq per siswa sesuai periode')

@section('content')
    @php
        $showKas = in_array($filters['type'], ['all', 'kas'], true);
        $showInfaq = in_array($filters['type'], ['all', 'infaq'], true);

        // Kolom tabel mengikuti jenis transaksi yang dipilih.
        $recapColumns = [
            ['label' => 'Siswa', 'data' => 'student_cell', 'orderable' => false],
            ['label' => 'Kelas', 'data' => 'class'],
        ];

        if ($showKas) {
            $recapColumns = array_merge($recapColumns, [
                ['label' => 'Kas Lunas', 'data' => 'cash_paid_label', 'orderable' => false],
                ['label' => 'Tunggakan', 'data' => 'cash_unpaid_label', 'orderable' => false],
                ['label' => 'Minggu Lunas', 'data' => 'weeks_paid_label', 'orderable' => false],
            ]);
        }

        if ($showInfaq) {
            $recapColumns = array_merge($recapColumns, [
                ['label' => 'Infaq Berbagi', 'data' => 'infaq_berbagi_label', 'orderable' => false],
                ['label' => 'Infaq Masjid', 'data' => 'infaq_masjid_label', 'orderable' => false],
                ['label' => 'Total Infaq', 'data' => 'infaq_total_label', 'orderable' => false],
            ]);
        }
    @endphp

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @if ($showKas)
            @include('layouts.partials.stat-card', [
                'label' => 'Kas Masuk',
                'value' => 'Rp ' . number_format($totals['cash_paid'], 0, ',', '.'),
                'hint' => 'Pembayaran berstatus lunas',
                'tone' => 'green',
            ])
            @include('layouts.partials.stat-card', [
                'label' => 'Kas Tunggakan',
                'value' => 'Rp ' . number_format($totals['cash_unpaid'], 0, ',', '.'),
                'hint' => 'Catatan belum dibayar',
                'tone' => 'red',
            ])
        @endif

        @if ($showInfaq)
            @include('layouts.partials.stat-card', [
                'label' => 'Infaq Berbagi',
                'value' => 'Rp ' . number_format($totals['infaq_berbagi'], 0, ',', '.'),
                'hint' => 'Infaq pagi berbagi',
                'tone' => 'orange',
            ])
            @include('layouts.partials.stat-card', [
                'label' => 'Infaq Masjid',
                'value' => 'Rp ' . number_format($totals['infaq_masjid'], 0, ',', '.'),
                'hint' => 'Infaq masjid',
                'tone' => 'navy',
            ])
        @endif
    </div>

    <div class="mt-6 rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
        <div class="border-b border-[#E2E8F0] px-6 py-4">
            <form method="GET" action="{{ route('treasurer.reports.index') }}" class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 lg:grid-cols-6">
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
                    <label for="type" class="mb-1.5 block text-[11px] font-bold text-[#1E2B49]">Jenis Transaksi</label>
                    <select id="type" name="type"
                            class="h-[38px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[12px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                        <option value="all" @selected($filters['type'] === 'all')>Semua</option>
                        <option value="kas" @selected($filters['type'] === 'kas')>Kas</option>
                        <option value="infaq" @selected($filters['type'] === 'infaq')>Infaq</option>
                    </select>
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
                    <label for="q" class="mb-1.5 block text-[11px] font-bold text-[#1E2B49]">Cari Siswa</label>
                    <input type="text" id="q" name="q" value="{{ $filters['q'] }}" placeholder="Nama atau NIS"
                           class="h-[38px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[12px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="h-[38px] flex-1 rounded-lg bg-[#304970] px-4 text-[12px] font-bold text-white transition hover:bg-[#1E2B49]">Terapkan</button>
                    <a href="{{ route('treasurer.reports.export', $filters) }}"
                       class="flex h-[38px] items-center justify-center rounded-lg border border-[#10B981] px-4 text-[12px] font-bold text-[#10B981] transition hover:bg-[#10B981] hover:text-white">
                        Ekspor Excel
                    </a>
                </div>
            </form>
        </div>

        <div class="border-t border-[#E2E8F0]">
            <x-data-table
                id="finance-recap-table"
                :url="route('treasurer.reports.data')"
                :filters="$filters"
                :columns="$recapColumns"
                :page-length="15"
                class="min-w-[860px]"
            />
        </div>
    </div>
@endsection
