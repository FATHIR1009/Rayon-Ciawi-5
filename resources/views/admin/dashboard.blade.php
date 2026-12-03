@extends('layouts.dashboard')

@section('title', 'Dashboard Admin')
@section('heading', 'Dashboard Pembimbing Siswa')
@section('subheading', 'Ringkasan data siswa dan keuangan Rayon Ciawi 5')

@section('content')
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @include('layouts.partials.stat-card', [
            'label' => 'Total Siswa',
            'value' => $stats['students'],
            'hint' => 'Siswa terdaftar di rayon',
            'tone' => 'navy',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Kas Masuk',
            'value' => 'Rp ' . number_format($stats['cash_paid'], 0, ',', '.'),
            'hint' => 'Total pembayaran berstatus lunas',
            'tone' => 'green',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Tunggakan Kas',
            'value' => 'Rp ' . number_format($stats['cash_unpaid'], 0, ',', '.'),
            'hint' => $stats['unpaid_count'] . ' catatan belum dibayar',
            'tone' => 'red',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Total Infaq',
            'value' => 'Rp ' . number_format($stats['infaq'], 0, ',', '.'),
            'hint' => 'Infaq masjid & pagi berbagi',
            'tone' => 'orange',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Siswa Menunggak',
            'value' => $stats['unpaid_students'],
            'hint' => 'Siswa dengan kas belum lunas',
            'tone' => 'red',
        ])
    </div>

    @if ($stats['unpaid_students'] > 0)
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#EF4444]/30 bg-[#EF4444]/5 px-6 py-4">
            <p class="text-[12px] text-[#1E2B49]">
                <span class="font-bold">{{ $stats['unpaid_students'] }} siswa</span> masih memiliki tunggakan kas.
            </p>
            <a href="{{ route('admin.finance.index') }}"
               class="rounded-lg bg-[#EF4444] px-4 py-2 text-[11px] font-bold text-white transition hover:bg-[#dc2626]">Lihat Rekap</a>
        </div>
    @endif

    <div class="mt-6 overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-4">
            <div>
                <h2 class="text-[14px] font-bold text-[#1E2B49]">Data Siswa Terbaru</h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">5 siswa yang terakhir ditambahkan</p>
            </div>
            <a href="{{ route('admin.students.index') }}"
               class="rounded-md bg-[#E8863A] px-3 py-1.5 text-[10px] font-bold uppercase tracking-wide text-white transition hover:bg-[#d9772e]">Kelola Data</a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-[12px]">
                <thead>
                    <tr class="bg-[#F1F4F8] text-[10px] uppercase tracking-wide text-[#6B7C96]">
                        <th class="px-6 py-3 font-bold">NIS</th>
                        <th class="px-6 py-3 font-bold">Nama</th>
                        <th class="px-6 py-3 font-bold">Kelas</th>
                        <th class="px-6 py-3 font-bold">Jabatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentStudents as $student)
                        <tr class="border-t border-[#E2E8F0] text-[#1E2B49]">
                            <td class="px-6 py-3 font-medium">{{ $student->nis }}</td>
                            <td class="px-6 py-3 font-semibold">{{ $student->name }}</td>
                            <td class="px-6 py-3">{{ $student->class }}</td>
                            <td class="px-6 py-3">
                                <span class="rounded-md bg-[#304970]/10 px-2 py-1 text-[10px] font-semibold text-[#304970]">
                                    {{ $student->position?->name ?? 'Belum ada jabatan' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr class="border-t border-[#E2E8F0]">
                            <td colspan="4" class="px-6 py-8 text-center text-[#6B7C96]">Belum ada data siswa.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
