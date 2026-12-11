@props([
    'status' => null,
    'label' => null,
])

@php
    // Peta tone badge agar status lintas modul tampil konsisten.
    $tones = [
        'PAID' => ['label' => 'Lunas', 'class' => 'bg-[#10B981]/10 text-[#10B981]'],
        'UNPAID' => ['label' => 'Belum Lunas', 'class' => 'bg-[#EF4444]/10 text-[#EF4444]'],
        'PENDING' => ['label' => 'Pending', 'class' => 'bg-[#F59E0B]/10 text-[#F59E0B]'],
        'VERIFIED' => ['label' => 'Terverifikasi', 'class' => 'bg-[#10B981]/10 text-[#10B981]'],
    ];

    $tone = $tones[$status] ?? ['label' => $status ?? '-', 'class' => 'bg-[#F1F4F8] text-[#6B7C96]'];
@endphp

<span class="inline-flex rounded-md px-2 py-1 text-[10px] font-bold {{ $tone['class'] }}">{{ $label ?? $tone['label'] }}</span>
