@extends('layouts.dashboard')

@section('title', 'Jadwal Piket')
@section('heading', 'Jadwal Piket Saya')
@section('subheading', 'Daftar tugas piket rayon dan kamar mandi Anda')

@section('content')
    @if (! $student)
        <div class="rounded-xl border border-[#E8863A]/30 bg-[#E8863A]/5 p-6">
            <h2 class="text-[14px] font-bold text-[#1E2B49]">Data siswa belum terhubung</h2>
            <p class="mt-1 text-[12px] text-[#6B7C96]">Hubungi Pembimbing Siswa untuk melengkapi data Anda.</p>
        </div>
    @else
        <div class="mb-6 rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-4">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[#304970] text-base font-extrabold text-white">
                        {{ \Illuminate\Support\Str::substr($student->name, 0, 1) }}
                    </span>
                    <div>
                        <h2 class="text-[15px] font-bold text-[#1E2B49]">{{ $student->name }}</h2>
                        <p class="text-[11px] text-[#6B7C96]">{{ $student->class }} &middot; NIS {{ $student->nis }}</p>
                    </div>
                </div>
                <span class="rounded-full bg-[#E8863A]/10 px-3 py-1.5 text-[11px] font-bold text-[#E8863A]">
                    {{ $student->position?->name ?? 'Anggota' }}
                </span>
            </div>
        </div>

        @if ($schedules->isEmpty())
            <div class="rounded-xl border border-dashed border-[#E2E8F0] bg-white px-6 py-14 text-center">
                <p class="text-[13px] font-semibold text-[#1E2B49]">Belum ada jadwal piket.</p>
                <p class="mt-1 text-[11px] text-[#6B7C96]">Jadwal akan muncul di sini setelah diatur oleh Pembimbing Siswa.</p>
            </div>
        @else
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @foreach ($schedules->groupBy('day') as $day => $daySchedules)
                    <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
                        <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-3">
                            <h3 class="text-[13px] font-bold text-[#1E2B49]">{{ $day }}</h3>
                            <span class="rounded-md bg-[#304970]/10 px-2 py-1 text-[10px] font-bold text-[#304970]">
                                {{ $daySchedules->count() }} tugas
                            </span>
                        </div>
                        <div class="divide-y divide-[#E2E8F0]">
                            @foreach ($daySchedules as $schedule)
                                <div class="px-6 py-4">
                                    <p class="text-[13px] font-semibold text-[#1E2B49]">{{ $schedule->task_type }}</p>
                                    <p class="mt-0.5 text-[11px] text-[#6B7C96]">{{ $schedule->location_detail ?: 'Lingkungan rayon' }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endif
@endsection
