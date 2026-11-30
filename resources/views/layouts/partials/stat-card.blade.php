@php
    $tone = $tone ?? 'navy';
    $valueClass = match ($tone) {
        'orange' => 'text-[#E8863A]',
        'green' => 'text-[#10B981]',
        'red' => 'text-[#EF4444]',
        default => 'text-[#1E2B49]',
    };
@endphp

<div class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
    <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[#6B7C96]">{{ $label }}</p>
    <p class="mt-2 text-[24px] font-extrabold leading-none {{ $valueClass }}">{{ $value }}</p>
    @isset($hint)
        <p class="mt-2 text-[11px] text-[#6B7C96]">{{ $hint }}</p>
    @endisset
</div>
