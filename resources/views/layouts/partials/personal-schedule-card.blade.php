<div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
    @include('layouts.partials.schedule-day-header', [
        'day' => $day,
        'date' => $date,
        'count' => $schedules->count(),
    ])

    <div class="divide-y divide-[#E2E8F0]">
        @foreach ($schedules as $schedule)
            @php
                $task = $schedule->taskForPosition($schedule->pivot?->position, $date);
            @endphp
            <div class="px-6 py-4">
                <div class="flex flex-wrap items-center gap-2">
                    <p class="text-[13px] font-semibold text-[#1E2B49]">{{ $schedule->task_type }}</p>
                    <span class="rounded-full px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide {{ $schedule->isRayon() ? 'bg-[#E8863A]/10 text-[#E8863A]' : 'bg-[#0EA5E9]/10 text-[#0EA5E9]' }}">
                        {{ $schedule->isRayon() ? 'Rayon' : 'WC' }}
                    </span>
                </div>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">{{ $schedule->location_detail ?: 'Lingkungan rayon' }}</p>
                @if ($task)
                    <p class="mt-1 inline-flex rounded-md bg-[#E8863A]/10 px-2 py-0.5 text-[10px] font-semibold text-[#E8863A]">
                        Tugas: {{ $task }}
                    </p>
                @endif
            </div>
        @endforeach
    </div>
</div>
