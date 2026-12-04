@extends('layouts.dashboard')

@section('title', 'Jadwal Piket')
@section('heading', 'Jadwal Piket')
@section('subheading', 'Lihat jadwal piket rayon dan WC. Pengelolaan jadwal dilakukan oleh Sekretaris.')

@section('content')
    <div class="space-y-4">
        @foreach (\App\Models\Schedule::DAYS as $day)
            @if ($schedules->has($day))
                <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-3">
                        <h2 class="text-[13px] font-bold text-[#1E2B49]">{{ $day }}</h2>
                        <span class="rounded-md bg-[#E8863A]/10 px-2 py-1 text-[10px] font-bold text-[#E8863A]">
                            {{ $schedules[$day]->count() }} jadwal
                        </span>
                    </div>

                    <div class="divide-y divide-[#E2E8F0]">
                        @foreach ($schedules[$day] as $schedule)
                            <div class="flex flex-wrap items-start justify-between gap-3 px-6 py-4">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-[13px] font-semibold text-[#1E2B49]">{{ $schedule->task_type }}</p>
                                        <span class="rounded-full px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide {{ $schedule->isRayon() ? 'bg-[#E8863A]/10 text-[#E8863A]' : 'bg-[#0EA5E9]/10 text-[#0EA5E9]' }}">
                                            {{ $schedule->isRayon() ? 'Rayon' : 'WC' }}
                                        </span>
                                    </div>
                                    <p class="mt-0.5 text-[11px] text-[#6B7C96]">{{ $schedule->location_detail ?: 'Lingkungan rayon' }}</p>
                                    <div class="mt-2 flex flex-wrap gap-1.5">
                                        @forelse ($schedule->students as $student)
                                            <span class="rounded-md bg-[#304970]/10 px-2 py-0.5 text-[10px] font-semibold text-[#304970]">{{ $student->name }}</span>
                                        @empty
                                            <span class="text-[10px] italic text-[#6B7C96]">Belum ada siswa ditugaskan.</span>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach

        @if ($schedules->isEmpty())
            <div class="rounded-xl border border-dashed border-[#E2E8F0] bg-white px-6 py-14 text-center">
                <p class="text-[13px] font-semibold text-[#1E2B49]">Belum ada jadwal piket.</p>
                <p class="mt-1 text-[11px] text-[#6B7C96]">Jadwal akan tampil setelah Sekretaris menyusunnya.</p>
            </div>
        @endif
    </div>
@endsection
