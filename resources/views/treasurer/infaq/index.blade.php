@extends('layouts.dashboard')

@section('title', 'Infaq')
@section('heading', 'Infaq')
@section('subheading', 'Catat infaq pagi berbagi dan infaq masjid siswa, lalu verifikasi laporan siswa')

@section('content')
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @include('layouts.partials.stat-card', [
            'label' => 'Infaq Berbagi',
            'value' => 'Rp ' . number_format($totals['berbagi'], 0, ',', '.'),
            'hint' => 'Terverifikasi · periode ' . $month,
            'tone' => 'orange',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Infaq Masjid',
            'value' => 'Rp ' . number_format($totals['masjid'], 0, ',', '.'),
            'hint' => 'Terverifikasi · periode ' . $month,
            'tone' => 'green',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Total Infaq',
            'value' => 'Rp ' . number_format($totals['berbagi'] + $totals['masjid'], 0, ',', '.'),
            'hint' => 'Hanya yang sudah diverifikasi',
            'tone' => 'navy',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Menunggu Verifikasi',
            'value' => $totals['pending'],
            'hint' => 'Laporan siswa pada periode ini',
            'tone' => 'red',
        ])
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="xl:col-span-1">
            <div class="rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-sm">
                <h2 class="text-[14px] font-bold text-[#1E2B49]">Input Infaq</h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">Catatan yang diinput bendahara langsung terverifikasi.</p>

                <form method="POST" id="treasurer-infaq-form" action="{{ route('treasurer.infaq.store') }}" class="mt-5 space-y-4">
                    @csrf

                    <div>
                        <label for="student_id" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Siswa</label>
                        <select id="student_id" name="student_id" required
                                class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                            <option value="">Pilih siswa</option>
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}" @selected((int) old('student_id') === $student->id)>
                                    {{ $student->name }} - {{ $student->class }}
                                </option>
                            @endforeach
                        </select>
                        @error('student_id')
                            <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="payment_date" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Tanggal</label>
                        <input type="date" id="payment_date" name="payment_date" required
                               value="{{ old('payment_date', now()->toDateString()) }}"
                               class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                        @error('payment_date')
                            <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="amount_berbagi" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Berbagi</label>
                            <input type="number" id="amount_berbagi" name="amount_berbagi" min="0" step="500"
                                   value="{{ old('amount_berbagi', 0) }}"
                                   class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                            @error('amount_berbagi')
                                <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="amount_masjid" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Masjid</label>
                            <input type="number" id="amount_masjid" name="amount_masjid" min="0" step="500"
                                   value="{{ old('amount_masjid', 0) }}"
                                   class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                            @error('amount_masjid')
                                <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <button type="submit" class="w-full rounded-lg bg-[#E8863A] px-4 py-2 text-[12px] font-bold text-white transition hover:bg-[#d9772e]">
                        Simpan Infaq
                    </button>
                </form>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm xl:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] px-6 py-4">
                <div>
                    <h2 class="text-[14px] font-bold text-[#1E2B49]">Riwayat Infaq</h2>
                    <p class="mt-0.5 text-[11px] text-[#6B7C96]">Transaksi infaq terbaru.</p>
                </div>
                <form method="GET" action="{{ route('treasurer.infaq.index') }}" class="flex flex-wrap items-center gap-2">
                    <input type="month" name="month" value="{{ $month }}"
                           class="h-[36px] rounded-lg border border-[#E2E8F0] bg-white px-2 text-[11px] font-semibold text-[#1E2B49]">
                    <select name="status"
                            class="h-[36px] rounded-lg border border-[#E2E8F0] bg-white px-2 text-[11px] font-semibold text-[#1E2B49]">
                        <option value="">Semua status</option>
                        <option value="{{ \App\Models\InfaqPayment::STATUS_PENDING }}" @selected($statusFilter === \App\Models\InfaqPayment::STATUS_PENDING)>Menunggu</option>
                        <option value="{{ \App\Models\InfaqPayment::STATUS_VERIFIED }}" @selected($statusFilter === \App\Models\InfaqPayment::STATUS_VERIFIED)>Terverifikasi</option>
                    </select>
                    <button type="submit" class="h-[36px] rounded-lg border border-[#E2E8F0] px-3 text-[11px] font-bold text-[#304970] hover:border-[#304970]">Filter</button>
                </form>
            </div>

            <div class="border-t border-[#E2E8F0]">
                <x-data-table
                    id="infaq-payments-table"
                    :url="route('treasurer.infaq.data')"
                    :filters="$filters"
                    :columns="[
                        ['label' => 'Siswa', 'data' => 'student_name', 'orderable' => false],
                        ['label' => 'Tanggal', 'data' => 'payment_date_label', 'orderable' => false],
                        ['label' => 'Berbagi', 'data' => 'amount_berbagi_label', 'orderable' => false],
                        ['label' => 'Masjid', 'data' => 'amount_masjid_label', 'orderable' => false],
                        ['label' => 'Status', 'data' => 'status_badge', 'orderable' => false],
                        ['label' => 'Dicatat Oleh', 'data' => 'recorded_by_name', 'orderable' => false],
                        ['label' => 'Aksi', 'data' => 'actions', 'orderable' => false, 'className' => 'text-right'],
                    ]"
                    :page-length="15"
                    class="min-w-[820px]"
                />
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.getElementById('treasurer-infaq-form');

            if (!form || !window.confirmAction) {
                return;
            }

            const rupiah = (value) => 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
            const formatDate = (value) => value ? value.split('-').reverse().join('/') : '-';

            form.addEventListener('submit', async (event) => {
                const studentSelect = form.querySelector('[name="student_id"]');
                const berbagi = parseFloat(form.querySelector('[name="amount_berbagi"]')?.value || 0) || 0;
                const masjid = parseFloat(form.querySelector('[name="amount_masjid"]')?.value || 0) || 0;

                if (!studentSelect?.value || berbagi + masjid <= 0) {
                    return;
                }

                event.preventDefault();

                const date = form.querySelector('[name="payment_date"]')?.value || '';
                const studentName = studentSelect.options[studentSelect.selectedIndex]?.text.trim() || '-';

                const confirmed = await window.confirmAction({
                    title: 'Simpan infaq ini?',
                    message: 'Catatan yang diinput bendahara langsung terverifikasi.',
                    details: [
                        { label: 'Siswa', value: studentName },
                        { label: 'Tanggal', value: formatDate(date) },
                        { label: 'Berbagi', value: rupiah(berbagi) },
                        { label: 'Masjid', value: rupiah(masjid) },
                        { label: 'Total', value: rupiah(berbagi + masjid) },
                    ],
                    confirmLabel: 'Ya, Simpan',
                    tone: 'orange',
                });

                if (confirmed) {
                    form.submit();
                }
            });
        })();
    </script>
@endpush
