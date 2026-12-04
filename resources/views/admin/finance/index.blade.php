@extends('layouts.dashboard')

@section('title', 'Keuangan')
@section('heading', 'Keuangan Rayon')
@section('subheading', 'Pantau data kas dan infaq (hanya lihat)')

@section('content')
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        @include('layouts.partials.stat-card', [
            'label' => 'Kas Masuk',
            'value' => 'Rp ' . number_format($totals['cash_paid'], 0, ',', '.'),
            'hint' => 'Pembayaran berstatus lunas',
            'tone' => 'green',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Tunggakan Kas',
            'value' => 'Rp ' . number_format($totals['cash_unpaid'], 0, ',', '.'),
            'hint' => 'Catatan belum dibayar',
            'tone' => 'red',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Total Infaq',
            'value' => 'Rp ' . number_format($totals['infaq'], 0, ',', '.'),
            'hint' => 'Infaq pagi berbagi & masjid',
            'tone' => 'orange',
        ])
    </div>

    <div class="mt-6 rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
        <div class="border-b border-[#E2E8F0] px-6 py-4">
            <form method="GET" action="{{ route('admin.finance.index') }}" class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <div>
                    <label for="from" class="mb-1.5 block text-[11px] font-bold text-[#1E2B49]">Dari Tanggal</label>
                    <input type="date" id="from" name="from" value="{{ $filters['from'] }}"
                           class="h-[38px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[12px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                </div>
                <div>
                    <label for="to" class="mb-1.5 block text-[11px] font-bold text-[#1E2B49]">Sampai Tanggal</label>
                    <input type="date" id="to" name="to" value="{{ $filters['to'] }}"
                           class="h-[38px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[12px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                </div>
                <div>
                    <label for="class" class="mb-1.5 block text-[11px] font-bold text-[#1E2B49]">Kelas</label>
                    <select id="class" name="class"
                            class="h-[38px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[12px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                        <option value="">Semua kelas</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class }}" @selected($filters['class'] === $class)>{{ $class }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="type" class="mb-1.5 block text-[11px] font-bold text-[#1E2B49]">Jenis Laporan</label>
                    <select id="type" name="type"
                            class="h-[38px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[12px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                        <option value="all" @selected($filters['type'] === 'all')>Semua</option>
                        <option value="kas" @selected($filters['type'] === 'kas')>Kas</option>
                        <option value="infaq" @selected($filters['type'] === 'infaq')>Infaq</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="h-[38px] flex-1 rounded-lg bg-[#304970] px-4 text-[12px] font-bold text-white transition hover:bg-[#1E2B49]">Terapkan</button>
                    <button type="submit" formaction="{{ route('admin.finance.export-pdf') }}"
                            class="h-[38px] flex-1 rounded-lg bg-[#E8863A] px-4 text-[12px] font-bold text-white transition hover:bg-[#d9772e]">Ekspor PDF</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Rekap Tunggakan --}}
    <div class="mt-6 overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-4">
            <div>
                <h2 class="text-[14px] font-bold text-[#1E2B49]">Rekap Tunggakan per Siswa</h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">Akumulasi kas dan infaq pada periode terpilih</p>
            </div>
            <span class="rounded-md bg-[#EF4444]/10 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wide text-[#EF4444]">
                {{ $recap->getCollection()->filter(fn ($student) => (float) $student->cash_unpaid > 0)->count() }} siswa menunggak
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-left text-[12px]">
                <thead>
                    <tr class="bg-[#F1F4F8] text-[10px] uppercase tracking-wide text-[#6B7C96]">
                        <th class="px-6 py-3 font-bold">NIS</th>
                        <th class="px-6 py-3 font-bold">Nama</th>
                        <th class="px-6 py-3 font-bold">Kelas</th>
                        <th class="px-6 py-3 font-bold">Jabatan</th>
                        @if ($filters['type'] !== 'infaq')
                            <th class="px-6 py-3 font-bold">Kas Lunas</th>
                            <th class="px-6 py-3 font-bold">Tunggakan</th>
                            <th class="px-6 py-3 font-bold">Minggu Lunas</th>
                        @endif
                        @if ($filters['type'] !== 'kas')
                            <th class="px-6 py-3 font-bold">Infaq Berbagi</th>
                            <th class="px-6 py-3 font-bold">Infaq Masjid</th>
                            <th class="px-6 py-3 font-bold">Total Infaq</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recap as $student)
                        <tr class="border-t border-[#E2E8F0] {{ (float) $student->cash_unpaid > 0 ? 'bg-[#EF4444]/5' : '' }} text-[#1E2B49]">
                            <td class="px-6 py-3 font-medium">{{ $student->nis }}</td>
                            <td class="px-6 py-3 font-semibold">{{ $student->name }}</td>
                            <td class="px-6 py-3">{{ $student->class }}</td>
                            <td class="px-6 py-3">{{ $student->position?->name ?? '-' }}</td>
                            @if ($filters['type'] !== 'infaq')
                                <td class="px-6 py-3">Rp {{ number_format((float) $student->cash_paid, 0, ',', '.') }}</td>
                                <td class="px-6 py-3 font-semibold {{ (float) $student->cash_unpaid > 0 ? 'text-[#EF4444]' : 'text-[#6B7C96]' }}">
                                    Rp {{ number_format((float) $student->cash_unpaid, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-3">{{ (int) $student->weeks_paid }} minggu</td>
                            @endif
                            @if ($filters['type'] !== 'kas')
                                <td class="px-6 py-3">Rp {{ number_format((float) $student->infaq_berbagi, 0, ',', '.') }}</td>
                                <td class="px-6 py-3">Rp {{ number_format((float) $student->infaq_masjid, 0, ',', '.') }}</td>
                                <td class="px-6 py-3 font-semibold">Rp {{ number_format((float) $student->infaq_berbagi + (float) $student->infaq_masjid, 0, ',', '.') }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr class="border-t border-[#E2E8F0]">
                            <td colspan="10" class="px-6 py-8 text-center text-[#6B7C96]">Belum ada data siswa pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($recap->hasPages())
            <div class="border-t border-[#E2E8F0] px-6 py-4">{{ $recap->links() }}</div>
        @endif
    </div>

    {{-- Kas --}}
    @if ($showCash)
    <div class="mt-6 overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-4">
            <div>
                <h2 class="text-[14px] font-bold text-[#1E2B49]">Riwayat Kas Mingguan</h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">Transaksi kas pada periode terpilih</p>
            </div>
            <span class="rounded-md bg-[#304970]/10 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wide text-[#304970]">Hanya Lihat</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-[12px]">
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
                    @forelse ($cashPayments as $payment)
                        <tr class="border-t border-[#E2E8F0] text-[#1E2B49]">
                            <td class="px-6 py-3">
                                <p class="font-semibold">{{ $payment->student?->name ?? '-' }}</p>
                                <p class="text-[10px] text-[#6B7C96]">{{ $payment->student?->nis ?? '-' }}</p>
                            </td>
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
                            <td colspan="6" class="px-6 py-8 text-center text-[#6B7C96]">Belum ada transaksi kas pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($cashPayments->hasPages())
            <div class="border-t border-[#E2E8F0] px-6 py-4">{{ $cashPayments->links() }}</div>
        @endif
    </div>
    @endif

    {{-- Infaq --}}
    @if ($showInfaq)
    <div class="mt-6 overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-4">
            <div>
                <h2 class="text-[14px] font-bold text-[#1E2B49]">Riwayat Infaq Jumat</h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">Transaksi infaq pada periode terpilih</p>
            </div>
            <span class="rounded-md bg-[#304970]/10 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wide text-[#304970]">Hanya Lihat</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-[12px]">
                <thead>
                    <tr class="bg-[#F1F4F8] text-[10px] uppercase tracking-wide text-[#6B7C96]">
                        <th class="px-6 py-3 font-bold">Siswa</th>
                        <th class="px-6 py-3 font-bold">Tanggal</th>
                        <th class="px-6 py-3 font-bold">Pagi Berbagi</th>
                        <th class="px-6 py-3 font-bold">Infaq Masjid</th>
                        <th class="px-6 py-3 font-bold">Total</th>
                        <th class="px-6 py-3 font-bold">Status</th>
                        <th class="px-6 py-3 font-bold">Dicatat Oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($infaqPayments as $payment)
                        <tr class="border-t border-[#E2E8F0] text-[#1E2B49]">
                            <td class="px-6 py-3">
                                <p class="font-semibold">{{ $payment->student?->name ?? '-' }}</p>
                                <p class="text-[10px] text-[#6B7C96]">{{ $payment->student?->nis ?? '-' }}</p>
                            </td>
                            <td class="px-6 py-3">{{ $payment->payment_date?->format('d/m/Y') }}</td>
                            <td class="px-6 py-3">Rp {{ number_format((float) $payment->amount_berbagi, 0, ',', '.') }}</td>
                            <td class="px-6 py-3">Rp {{ number_format((float) $payment->amount_masjid, 0, ',', '.') }}</td>
                            <td class="px-6 py-3 font-semibold">Rp {{ number_format((float) $payment->amount_berbagi + (float) $payment->amount_masjid, 0, ',', '.') }}</td>
                            <td class="px-6 py-3">
                                @if ($payment->isVerified())
                                    <span class="rounded-md bg-[#10B981]/10 px-2 py-1 text-[10px] font-bold text-[#10B981]">TERVERIFIKASI</span>
                                @else
                                    <span class="rounded-md bg-[#E8863A]/10 px-2 py-1 text-[10px] font-bold text-[#E8863A]">MENUNGGU</span>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-[#6B7C96]">{{ $payment->recordedBy?->username ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr class="border-t border-[#E2E8F0]">
                            <td colspan="7" class="px-6 py-8 text-center text-[#6B7C96]">Belum ada transaksi infaq pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($infaqPayments->hasPages())
            <div class="border-t border-[#E2E8F0] px-6 py-4">{{ $infaqPayments->links() }}</div>
        @endif
    </div>
    @endif
@endsection
