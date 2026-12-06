@extends('layouts.dashboard')

@section('title', 'Dashboard Bendahara')
@section('heading', 'Dashboard Bendahara')
@section('subheading', 'Ringkasan kondisi keuangan kas dan infaq rayon')

@section('content')
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @include('layouts.partials.stat-card', [
            'label' => 'Kas Masuk',
            'value' => 'Rp ' . number_format($stats['cash_paid'], 0, ',', '.'),
            'hint' => $stats['paid_count'] . ' pembayaran lunas',
            'tone' => 'green',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Tunggakan Kas',
            'value' => 'Rp ' . number_format($stats['cash_unpaid'], 0, ',', '.'),
            'hint' => $stats['unpaid_count'] . ' catatan belum dibayar',
            'tone' => 'red',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Total Infaq',
            'value' => 'Rp ' . number_format($stats['infaq'], 0, ',', '.'),
            'hint' => $stats['infaq_pending'] > 0 ? $stats['infaq_pending'] . ' menunggu verifikasi' : 'Infaq masjid & pagi berbagi',
            'tone' => 'orange',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Total Transaksi Kas',
            'value' => $stats['paid_count'] + $stats['unpaid_count'],
            'hint' => 'Seluruh catatan kas',
            'tone' => 'navy',
        ])
    </div>

    <div class="mt-6 rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-4">
            <div>
                <h2 class="text-[14px] font-bold text-[#1E2B49]">Grafik Kas 6 Bulan Terakhir</h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">Perbandingan pembayaran lunas dan tunggakan per bulan</p>
            </div>
            <span class="rounded-md bg-[#304970]/10 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wide text-[#304970]">Bulanan</span>
        </div>
        <div class="px-6 py-5">
            <div class="relative h-[260px]">
                <canvas id="cash-chart"></canvas>
            </div>
        </div>
    </div>

    <div class="mt-6 overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-4">
            <div>
                <h2 class="text-[14px] font-bold text-[#1E2B49]">Pembayaran Kas Terbaru</h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">5 transaksi terakhir yang tercatat</p>
            </div>
            <span class="rounded-md bg-[#10B981]/10 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wide text-[#10B981]">Bendahara</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-[12px]">
                <thead>
                    <tr class="bg-[#F1F4F8] text-[10px] uppercase tracking-wide text-[#6B7C96]">
                        <th class="px-6 py-3 font-bold">Siswa</th>
                        <th class="px-6 py-3 font-bold">Minggu</th>
                        <th class="px-6 py-3 font-bold">Tanggal</th>
                        <th class="px-6 py-3 font-bold">Jumlah</th>
                        <th class="px-6 py-3 font-bold">Status</th>
                        <th class="px-6 py-3 font-bold">Dicatat Oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentPayments as $payment)
                        <tr class="border-t border-[#E2E8F0] text-[#1E2B49]">
                            <td class="px-6 py-3 font-semibold">{{ $payment->student?->name ?? '-' }}</td>
                            <td class="px-6 py-3">Minggu {{ $payment->week_number }}</td>
                            <td class="px-6 py-3">{{ $payment->payment_date?->format('d/m/Y') }}</td>
                            <td class="px-6 py-3 font-semibold">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                            <td class="px-6 py-3">
                                @if ($payment->status === 'PAID')
                                    <span class="rounded-md bg-[#10B981]/10 px-2 py-1 text-[10px] font-bold text-[#10B981]">LUNAS</span>
                                @else
                                    <span class="rounded-md bg-[#EF4444]/10 px-2 py-1 text-[10px] font-bold text-[#EF4444]">BELUM</span>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-[#6B7C96]">{{ $payment->recordedBy?->username ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr class="border-t border-[#E2E8F0]">
                            <td colspan="6" class="px-6 py-8 text-center text-[#6B7C96]">Belum ada transaksi kas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6">
        <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="text-[14px] font-bold text-[#1E2B49]">Jadwal Piket Saya</h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">Piket rayon dan kamar mandi yang menjadi tugas Anda</p>
            </div>
            <a href="{{ route('student.schedule.index') }}" class="text-[10px] font-bold text-[#E8863A]">Lihat semua</a>
        </div>

        @if ($scheduleDays->isEmpty())
            <div class="rounded-xl border border-dashed border-[#E2E8F0] bg-white px-6 py-10 text-center">
                <p class="text-[12px] font-semibold text-[#1E2B49]">Belum ada jadwal piket untuk Anda.</p>
            </div>
        @else
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @foreach ($scheduleDays as $group)
                    @include('layouts.partials.personal-schedule-card', [
                        'day' => $group['day'],
                        'date' => $group['date'],
                        'schedules' => $group['schedules'],
                    ])
                @endforeach
            </div>
        @endif
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            const chart = @json($chart);
            const canvas = document.getElementById('cash-chart');

            if (!canvas || typeof Chart === 'undefined') {
                return;
            }

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: chart.labels,
                    datasets: [
                        {
                            label: 'Kas Lunas',
                            data: chart.paid,
                            backgroundColor: '#10B981',
                            borderRadius: 6,
                            maxBarThickness: 28,
                        },
                        {
                            label: 'Tunggakan',
                            data: chart.unpaid,
                            backgroundColor: '#EF4444',
                            borderRadius: 6,
                            maxBarThickness: 28,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: (value) => 'Rp ' + new Intl.NumberFormat('id-ID').format(value),
                            },
                        },
                        x: { grid: { display: false } },
                    },
                    plugins: { legend: { position: 'bottom' } },
                },
            });
        })();
    </script>
@endsection
