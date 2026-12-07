@php
    $isRayon = $type === \App\Models\Schedule::TYPE_RAYON;
    $total = $groups->sum(fn (array $group) => $group['schedules']->count());
@endphp

<div class="flex flex-col gap-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <span class="h-2.5 w-2.5 rounded-full {{ $isRayon ? 'bg-[#E8863A]' : 'bg-[#0EA5E9]' }}"></span>
            <h3 class="text-[13px] font-bold text-[#1E2B49]">{{ $title }}</h3>
        </div>
        <span class="rounded-md px-2 py-0.5 text-[10px] font-bold {{ $isRayon ? 'bg-[#E8863A]/10 text-[#E8863A]' : 'bg-[#0EA5E9]/10 text-[#0EA5E9]' }}">
            {{ $total }} jadwal
        </span>
    </div>

    @if ($groups->isEmpty())
        <div class="rounded-xl border border-dashed border-[#E2E8F0] bg-white px-6 py-10 text-center">
            <p class="text-[12px] font-semibold text-[#1E2B49]">Tidak ada jadwal {{ $isRayon ? 'piket rayon' : 'piket WC' }}.</p>
        </div>
    @else
        @foreach ($groups as $group)
            @include('layouts.partials.personal-schedule-card', [
                'day' => $group['day'],
                'date' => $group['date'],
                'schedules' => $group['schedules'],
            ])
        @endforeach
    @endif
</div>
