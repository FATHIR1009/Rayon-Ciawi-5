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

        @if ($days->isEmpty())
            <div class="rounded-xl border border-dashed border-[#E2E8F0] bg-white px-6 py-14 text-center">
                <p class="text-[13px] font-semibold text-[#1E2B49]">Belum ada jadwal piket.</p>
                <p class="mt-1 text-[11px] text-[#6B7C96]">Jadwal akan muncul di sini setelah diatur oleh Pembimbing Siswa.</p>
            </div>
        @else
            <div class="mb-4 rounded-lg border border-[#304970]/15 bg-[#304970]/5 px-4 py-3">
                <p class="text-[11px] font-semibold text-[#304970]">
                    Tugas rayon bergilir otomatis setiap Senin dalam siklus {{ \App\Support\PicketWeek::WEEKS }} minggu.
                    Minggu ini putaran ke-{{ $currentWeek }} dari {{ \App\Support\PicketWeek::WEEKS }}
                    ({{ \App\Support\PicketWeek::weekRangeLabel(\App\Support\PicketDay::today()) }}).
                </p>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @foreach ($days as $group)
                    @include('layouts.partials.personal-schedule-card', [
                        'day' => $group['day'],
                        'date' => $group['date'],
                        'schedules' => $group['schedules'],
                    ])
                @endforeach
            </div>
        @endif
    @endif
@endsection
