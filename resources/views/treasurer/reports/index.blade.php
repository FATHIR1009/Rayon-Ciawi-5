@extends('layouts.dashboard')

@section('title', 'Rekap & Laporan')
@section('heading', 'Rekap & Laporan Keuangan')
@section('subheading', 'Ringkasan kas dan infaq per siswa sesuai periode')

@section('content')
    @php
        $showKas = in_array($filters['type'], ['all', 'kas'], true);
        $showInfaq = in_array($filters['type'], ['all', 'infaq'], true);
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

        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] text-left text-[12px]">
                <thead>
                    <tr class="bg-[#F1F4F8] text-[10px] uppercase tracking-wide text-[#6B7C96]">
                        <th class="px-6 py-3 font-bold">Siswa</th>
                        <th class="px-6 py-3 font-bold">Kelas</th>
                        @if ($showKas)
                            <th class="px-6 py-3 font-bold">Kas Lunas</th>
                            <th class="px-6 py-3 font-bold">Tunggakan</th>
                            <th class="px-6 py-3 font-bold">Minggu Lunas</th>
                        @endif
                        @if ($showInfaq)
                            <th class="px-6 py-3 font-bold">Infaq Berbagi</th>
                            <th class="px-6 py-3 font-bold">Infaq Masjid</th>
                            <th class="px-6 py-3 font-bold">Total Infaq</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        <tr class="border-t border-[#E2E8F0] text-[#1E2B49]">
                            <td class="px-6 py-3">
                                <p class="font-semibold">{{ $student->name }}</p>
                                <p class="text-[10px] text-[#6B7C96]">{{ $student->nis }}</p>
                            </td>
                            <td class="px-6 py-3">{{ $student->class }}</td>
                            @if ($showKas)
                                <td class="px-6 py-3 font-semibold text-[#10B981]">Rp {{ number_format((float) $student->cash_paid, 0, ',', '.') }}</td>
                                <td class="px-6 py-3 font-semibold text-[#EF4444]">Rp {{ number_format((float) $student->cash_unpaid, 0, ',', '.') }}</td>
                                <td class="px-6 py-3">{{ (int) $student->weeks_paid }} minggu</td>
                            @endif
                            @if ($showInfaq)
                                <td class="px-6 py-3">Rp {{ number_format((float) $student->infaq_berbagi, 0, ',', '.') }}</td>
                                <td class="px-6 py-3">Rp {{ number_format((float) $student->infaq_masjid, 0, ',', '.') }}</td>
                                <td class="px-6 py-3 font-semibold">Rp {{ number_format((float) $student->infaq_berbagi + (float) $student->infaq_masjid, 0, ',', '.') }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr class="border-t border-[#E2E8F0]">
                            <td colspan="8" class="px-6 py-10 text-center text-[12px] text-[#6B7C96]">Tidak ada data pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($students->hasPages())
            <div class="border-t border-[#E2E8F0] px-6 py-4">{{ $students->links() }}</div>
        @endif
    </div>
@endsection
