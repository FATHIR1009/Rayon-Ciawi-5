@extends('layouts.dashboard')

@section('title', 'Dashboard Sekretaris')
@section('heading', 'Dashboard Sekretaris')
@section('subheading', 'Ringkasan struktur anggota dan jadwal piket rayon.')

@section('content')
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @include('layouts.partials.stat-card', [
            'label' => 'Total Anggota',
            'value' => $stats['students'],
            'hint' => 'Siswa terdaftar di rayon',
            'tone' => 'navy',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Jabatan',
            'value' => $stats['positions'],
            'hint' => 'Jabatan pada struktur',
            'tone' => 'green',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Jadwal Rayon',
            'value' => $stats['rayon_schedules'],
            'hint' => 'Jadwal piket rayon tersusun',
            'tone' => 'orange',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Piket Hari Ini',
            'value' => $stats['today_students'],
            'hint' => $todayName ? 'Siswa bertugas hari '.$todayName.', '.$today->locale('id')->translatedFormat('j F Y') : 'Hari ini bukan hari piket',
            'tone' => 'navy',
        ])
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-2">
            <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-4">
                    <div>
                        <h2 class="text-[14px] font-bold text-[#1E2B49]">Piket Rayon Hari Ini</h2>
                        <p class="mt-0.5 text-[11px] text-[#6B7C96]">{{ $todayName ? 'Jadwal hari '.$todayName.', '.$today->locale('id')->translatedFormat('j F Y') : 'Tidak ada piket pada hari ini' }}</p>
                    </div>
                    <a href="{{ route('secretary.schedules.index') }}"
                       class="rounded-md bg-[#E8863A] px-3 py-1.5 text-[10px] font-bold uppercase tracking-wide text-white transition hover:bg-[#d9772e]">Kelola Jadwal</a>
                </div>

                <div class="divide-y divide-[#E2E8F0]">
                    @forelse ($todaySchedules as $schedule)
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
                    <h2 class="text-[13px] font-bold text-[#1E2B49]">Struktur Anggota</h2>
                    <a href="{{ route('secretary.structure.index') }}" class="text-[10px] font-bold text-[#E8863A]">Kelola</a>
                </div>

                <div class="mt-4 space-y-2.5">
                    @forelse ($positions as $position)
                        <div class="flex items-center justify-between gap-3">
                            <span class="truncate text-[12px] font-semibold text-[#1E2B49]">{{ $position->name }}</span>
                            <span class="shrink-0 rounded-md bg-[#304970]/10 px-2 py-0.5 text-[10px] font-bold text-[#304970]">{{ $position->students_count }} siswa</span>
                        </div>
                    @empty
                        <p class="text-[11px] text-[#6B7C96]">Belum ada jabatan.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-[#6366F1]/30 bg-[#6366F1]/5 p-5">
                <p class="text-[12px] font-bold text-[#1E2B49]">Tugas Sekretaris</p>
                <p class="mt-1 text-[11px] leading-relaxed text-[#6B7C96]">
                    Menyusun struktur anggota dan jadwal piket rayon Senin–Jumat. Jabatan Bendahara dan Sekretaris tetap diatur admin.
                </p>
            </div>
        </div>
    </div>
@endsection
