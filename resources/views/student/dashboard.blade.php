@extends('layouts.dashboard')

@section('title', 'Dashboard Siswa')
@section('heading', 'Dashboard Siswa')
@section('subheading', 'Ringkasan informasi pribadi, jadwal, dan pembayaran Anda')

@section('content')
    @if (! $student)
        <div class="rounded-xl border border-[#E8863A]/30 bg-[#E8863A]/5 p-6">
            <h2 class="text-[14px] font-bold text-[#1E2B49]">Data siswa belum terhubung</h2>
            <p class="mt-1 text-[12px] text-[#6B7C96]">
                Akun ini belum memiliki data siswa. Silakan hubungi Pembimbing Siswa untuk melengkapi data Anda.
            </p>
        </div>
    @else
        @php
            $lastCash = $recentCash->first();
        @endphp

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @include('layouts.partials.stat-card', [
                'label' => 'Status Kas Terakhir',
                'value' => $lastCash ? ($lastCash->status === 'PAID' ? 'Lunas' : 'Belum Bayar') : '-',
                'hint' => $lastCash ? 'Minggu ke-' . $lastCash->week_number : 'Belum ada catatan kas',
                'tone' => $lastCash && $lastCash->status === 'PAID' ? 'green' : 'red',
            ])
            @include('layouts.partials.stat-card', [
                'label' => 'Total Infaq Saya',
                'value' => 'Rp ' . number_format($totalInfaq, 0, ',', '.'),
                'hint' => $pendingInfaq > 0 ? 'Terverifikasi · ' . $pendingInfaq . ' menunggu verifikasi' : 'Infaq masjid & pagi berbagi',
                'tone' => 'orange',
            ])
            @include('layouts.partials.stat-card', [
                'label' => 'Jadwal Piket',
                'value' => $schedules->count(),
                'hint' => 'Jadwal yang menjadi tugas Anda',
                'tone' => 'navy',
            ])
            @include('layouts.partials.stat-card', [
                'label' => 'Jabatan',
                'value' => $student->position?->name ?? 'Anggota',
                'hint' => 'Struktur organisasi rayon',
                'tone' => 'navy',
            ])
        </div>

        <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
            <div class="rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-sm xl:col-span-1">
                <div class="flex items-center gap-4">
                    <span class="flex h-14 w-14 items-center justify-center rounded-full bg-[#304970] text-lg font-extrabold text-white">
                        {{ \Illuminate\Support\Str::substr($student->name, 0, 1) }}
                    </span>
                    <div class="min-w-0">
                        <h2 class="truncate text-[15px] font-bold text-[#1E2B49]">{{ $student->name }}</h2>
                        <p class="text-[11px] text-[#6B7C96]">{{ $student->class }} &middot; NIS {{ $student->nis }}</p>
                    </div>
                </div>
                <dl class="mt-5 space-y-3 text-[12px]">
                    <div class="flex justify-between gap-3">
                        <dt class="text-[#6B7C96]">Jabatan</dt>
                        <dd class="text-right font-semibold text-[#1E2B49]">{{ $student->position?->name ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-[#6B7C96]">NIS</dt>
                        <dd class="text-right font-semibold text-[#1E2B49]">{{ $student->nis }}</dd>
                    </div>
                    <div>
                        <dt class="text-[#6B7C96]">Bio</dt>
                        <dd class="mt-1 text-[#1E2B49]">{{ $student->bio ?: 'Belum ada bio.' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm xl:col-span-2">
                <div class="border-b border-[#E2E8F0] px-6 py-4">
                    <h2 class="text-[14px] font-bold text-[#1E2B49]">Riwayat Kas Terakhir</h2>
                    <p class="mt-0.5 text-[11px] text-[#6B7C96]">Pembayaran uang kas mingguan Anda</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[520px] text-left text-[12px]">
                        <thead>
                            <tr class="bg-[#F1F4F8] text-[10px] uppercase tracking-wide text-[#6B7C96]">
                                <th class="px-6 py-3 font-bold">Minggu</th>
                                <th class="px-6 py-3 font-bold">Tanggal</th>
                                <th class="px-6 py-3 font-bold">Jumlah</th>
                                <th class="px-6 py-3 font-bold">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentCash as $payment)
                                <tr class="border-t border-[#E2E8F0] text-[#1E2B49]">
                                    <td class="px-6 py-3 font-semibold">Minggu {{ $payment->week_number }}</td>
                                    <td class="px-6 py-3">{{ $payment->payment_date?->format('d/m/Y') }}</td>
                                    <td class="px-6 py-3 font-semibold">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                                    <td class="px-6 py-3">
                                        @if ($payment->status === 'PAID')
                                            <span class="rounded-md bg-[#10B981]/10 px-2 py-1 text-[10px] font-bold text-[#10B981]">LUNAS</span>
                                        @else
                                            <span class="rounded-md bg-[#EF4444]/10 px-2 py-1 text-[10px] font-bold text-[#EF4444]">BELUM</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr class="border-t border-[#E2E8F0]">
                                    <td colspan="4" class="px-6 py-8 text-center text-[#6B7C96]">Belum ada catatan kas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="mt-6 overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
            <div class="border-b border-[#E2E8F0] px-6 py-4">
                <h2 class="text-[14px] font-bold text-[#1E2B49]">Jadwal Piket Saya</h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">Piket rayon dan kamar mandi</p>
            </div>
            <div class="divide-y divide-[#E2E8F0]">
                @forelse ($schedules as $schedule)
                    <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#304970]/10 text-[#304970]">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                            </span>
                            <div>
                                <p class="text-[13px] font-semibold text-[#1E2B49]">{{ $schedule->task_type }}</p>
                                <p class="text-[11px] text-[#6B7C96]">{{ $schedule->location_detail ?: 'Lingkungan rayon' }}</p>
                            </div>
                        </div>
                        <span class="rounded-md bg-[#E8863A]/10 px-3 py-1.5 text-[11px] font-bold text-[#E8863A]">{{ $schedule->day }}</span>
                    </div>
                @empty
                    <p class="px-6 py-8 text-center text-[12px] text-[#6B7C96]">Belum ada jadwal piket untuk Anda.</p>
                @endforelse
            </div>
        </div>
    @endif
@endsection
