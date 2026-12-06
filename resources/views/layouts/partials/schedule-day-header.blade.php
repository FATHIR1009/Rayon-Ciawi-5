@php
    $isToday = $date ? $date->isSameDay(\App\Support\PicketDay::today()) : false;
    $week = $date ? \App\Support\PicketWeek::weekNumber($date) : null;
@endphp

<div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#E2E8F0] px-6 py-3">
    <div class="flex flex-wrap items-center gap-2">
        <h2 class="text-[13px] font-bold text-[#1E2B49]">{{ $day }}</h2>
        @if ($date)
            <span class="text-[11px] font-semibold text-[#6B7C96]">{{ $date->locale('id')->translatedFormat('j F Y') }}</span>
        @endif
        @if ($isToday)
            <span class="rounded-md bg-[#10B981]/10 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide text-[#10B981]">Hari ini</span>
        @endif
        @if ($week && $date)
            <span class="rounded-md bg-[#304970]/10 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide text-[#304970]">
                Minggu ke-{{ $week }} dari {{ \App\Support\PicketWeek::WEEKS }} &middot; {{ \App\Support\PicketWeek::weekRangeLabel($date) }}
            </span>
        @endif
    </div>
    <span class="rounded-md bg-[#E8863A]/10 px-2 py-1 text-[10px] font-bold text-[#E8863A]">{{ $count }} jadwal</span>
</div>
