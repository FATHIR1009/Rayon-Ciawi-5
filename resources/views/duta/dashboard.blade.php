@extends('layouts.dashboard')

@section('title', 'Dashboard Duta Kebersihan')
@section('heading', 'Dashboard Duta Kebersihan')
@section('subheading', 'Pantau dan laporkan pelaksanaan piket rayon.')

@section('content')
    @php
        $reportUrl = \App\Support\PicketDay::canEdit($today)
            ? route('duta.reports.index', ['date' => $today->toDateString()])
            : route('duta.reports.index');
    @endphp

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @include('layouts.partials.stat-card', [
            'label' => 'Siswa Piket Hari Ini',
            'value' => $totalStudents,
            'hint' => $todayName ? 'Terjadwal piket rayon hari '.$todayName.', '.$today->locale('id')->translatedFormat('j F Y') : 'Hari ini bukan hari piket',
            'tone' => 'navy',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Sudah Hadir',
            'value' => $presentStudents,
            'hint' => 'Berdasarkan laporan tersimpan',
            'tone' => 'green',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Status Laporan',
            'value' => $hasReport ? 'Sudah' : 'Belum',
            'hint' => $hasReport ? 'Laporan hari ini tersimpan' : 'Laporan hari ini belum diisi',
            'tone' => $hasReport ? 'green' : 'red',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Tanggal',
            'value' => $today->locale('id')->translatedFormat('d M'),
            'hint' => $today->locale('id')->translatedFormat('l, Y'),
            'tone' => 'orange',
        ])
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-2">
            <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] px-6 py-4">
                    <div>
                        <h2 class="text-[14px] font-bold text-[#1E2B49]">Piket Rayon Hari Ini</h2>
                        <p class="mt-0.5 text-[11px] text-[#6B7C96]">
                            {{ $todayName ? 'Daftar siswa yang dijadwalkan hari '.$todayName.', '.$today->locale('id')->translatedFormat('j F Y') : 'Tidak ada piket pada hari ini' }}
                        </p>
                    </div>
                    <a href="{{ $reportUrl }}"
                       class="rounded-md bg-[#E8863A] px-3 py-1.5 text-[10px] font-bold uppercase tracking-wide text-white transition hover:bg-[#d9772e]">
                        {{ $hasReport ? 'Lihat Laporan' : 'Isi Laporan' }}
                    </a>
                </div>

                <div class="divide-y divide-[#E2E8F0]">
                    @forelse ($schedules as $schedule)
                        <div class="px-6 py-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-[13px] font-semibold text-[#1E2B49]">{{ $schedule->task_type }}</p>
                                <span class="text-[10px] text-[#6B7C96]">{{ $schedule->location_detail ?: 'Lingkungan rayon' }}</span>
                            </div>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @forelse ($schedule->students as $student)
                                    @php
                                        $task = $schedule->taskFor($student, $today);
                                    @endphp
                                    <span class="rounded-md bg-[#304970]/10 px-2 py-0.5 text-[10px] font-semibold text-[#304970]">{{ $student->name }}</span>
                                    @if ($task)
                                        <span class="rounded-md bg-[#E8863A]/10 px-2 py-0.5 text-[10px] font-semibold text-[#E8863A]">{{ $task }}</span>
                                    @endif
                                @empty
                                    <span class="text-[10px] italic text-[#6B7C96]">Belum ada siswa ditugaskan.</span>
                                @endforelse
                            </div>
                        </div>
                    @empty
                        <p class="px-6 py-10 text-center text-[12px] text-[#6B7C96]">Belum ada jadwal rayon untuk hari ini.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <div class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-[13px] font-bold text-[#1E2B49]">Riwayat Terakhir</h2>
                    <a href="{{ route('duta.reports.index') }}" class="text-[10px] font-bold text-[#E8863A]">Lihat Semua</a>
                </div>

                <div class="mt-4 space-y-2">
                    @forelse ($history as $row)
                        @php
                            $rowDate = \App\Support\PicketDay::parse((string) $row->report_date);
                        @endphp

                        <a href="{{ route('duta.reports.index', ['date' => (string) $row->report_date]) }}"
                           class="flex items-center justify-between gap-3 rounded-lg border border-[#E2E8F0] px-3 py-2.5 transition hover:border-[#E8863A]/50">
                            <div class="min-w-0">
                                <p class="truncate text-[11px] font-semibold text-[#1E2B49]">
                                    {{ $rowDate ? $rowDate->locale('id')->translatedFormat('l, d M Y') : $row->report_date }}
                                </p>
                                <p class="text-[10px] text-[#6B7C96]">{{ (int) $row->present }}/{{ (int) $row->total }} hadir</p>
                            </div>
                            <span class="shrink-0 text-[10px] font-bold text-[#E8863A]">Lihat</span>
                        </a>
                    @empty
                        <p class="rounded-lg border border-dashed border-[#E2E8F0] px-3 py-6 text-center text-[11px] text-[#6B7C96]">
                            Belum ada laporan tersimpan.
                        </p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-[#0EA5E9]/30 bg-[#0EA5E9]/5 p-5">
                <p class="text-[12px] font-bold text-[#1E2B49]">Tanggung jawab Duta</p>
                <p class="mt-1 text-[11px] leading-relaxed text-[#6B7C96]">
                    Ceklis siswa yang benar-benar melaksanakan piket rayon. Piket WC tidak termasuk laporan Duta Kebersihan.
                </p>
            </div>
        </div>
    </div>
@endsection
