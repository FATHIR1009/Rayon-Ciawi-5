@extends('layouts.dashboard')

@section('title', 'Keuangan Saya')
@section('heading', 'Keuangan Saya')
@section('subheading', 'Riwayat kas mingguan dan infaq pribadi Anda')

@section('content')
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @include('layouts.partials.stat-card', [
            'label' => 'Kas Lunas',
            'value' => 'Rp ' . number_format($totals['cash_paid'], 0, ',', '.'),
            'hint' => 'Total kas yang sudah dibayar',
            'tone' => 'green',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Tunggakan Kas',
            'value' => 'Rp ' . number_format($totals['cash_unpaid'], 0, ',', '.'),
            'hint' => 'Total kas yang belum dibayar',
            'tone' => 'red',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Infaq Terverifikasi',
            'value' => 'Rp ' . number_format($totals['infaq_verified'], 0, ',', '.'),
            'hint' => 'Sudah disetujui bendahara',
            'tone' => 'orange',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Menunggu Verifikasi',
            'value' => $totals['infaq_pending'],
            'hint' => 'Laporan infaq yang belum disetujui',
            'tone' => 'navy',
        ])
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="xl:col-span-1">
            <div class="rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-sm">
                <h2 class="text-[14px] font-bold text-[#1E2B49]">
                    {{ $editing ? 'Edit Infaq' : 'Lapor Infaq' }}
                </h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">
                    {{ $editing ? 'Perbarui laporan selama belum diverifikasi.' : 'Isi minimal salah satu nominal infaq.' }}
                </p>

                <form method="POST" id="infaq-form" data-mode="{{ $editing ? 'edit' : 'create' }}"
                      action="{{ $editing ? route('student.infaq.update', $editing) : route('student.infaq.store') }}"
                      class="mt-5 space-y-4">
                    @csrf
                    @if ($editing)
                        @method('PUT')
                    @endif

                    <div>
                        <label for="payment_date" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Tanggal</label>
                        <input type="date" id="payment_date" name="payment_date" required
                               value="{{ old('payment_date', $editing?->payment_date?->toDateString() ?? now()->toDateString()) }}"
                               class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                        @error('payment_date')
                            <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="amount_berbagi" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Berbagi</label>
                            <input type="number" id="amount_berbagi" name="amount_berbagi" min="0" step="500"
                                   value="{{ old('amount_berbagi', (float) ($editing?->amount_berbagi ?? 0)) }}"
                                   class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                            @error('amount_berbagi')
                                <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="amount_masjid" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Masjid</label>
                            <input type="number" id="amount_masjid" name="amount_masjid" min="0" step="500"
                                   value="{{ old('amount_masjid', (float) ($editing?->amount_masjid ?? 0)) }}"
                                   class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                            @error('amount_masjid')
                                <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <button type="submit" class="w-full rounded-lg bg-[#E8863A] px-4 py-2 text-[12px] font-bold text-white transition hover:bg-[#d9772e]">
                        {{ $editing ? 'Simpan Perubahan' : 'Kirim Infaq' }}
                    </button>

                    @if ($editing)
                        <a href="{{ route('student.finance.index') }}"
                           class="block text-center text-[11px] font-semibold text-[#6B7C96] hover:text-[#304970]">
                            Batal edit
                        </a>
                    @endif
                </form>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm xl:col-span-2">
            <div class="border-b border-[#E2E8F0] px-6 py-4">
                <h2 class="text-[14px] font-bold text-[#1E2B49]">Riwayat Infaq Saya</h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">Infaq yang sudah diverifikasi maupun masih menunggu.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-[12px]">
                    <thead>
                        <tr class="bg-[#F1F4F8] text-[10px] uppercase tracking-wide text-[#6B7C96]">
                            <th class="px-6 py-3 font-bold">Tanggal</th>
                            <th class="px-6 py-3 font-bold">Berbagi</th>
                            <th class="px-6 py-3 font-bold">Masjid</th>
                            <th class="px-6 py-3 font-bold">Status</th>
                            <th class="px-6 py-3 text-right font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($infaqPayments as $payment)
                            <tr class="border-t border-[#E2E8F0] text-[#1E2B49]">
                                <td class="px-6 py-3">{{ $payment->payment_date?->format('d/m/Y') }}</td>
                                <td class="px-6 py-3">Rp {{ number_format((float) $payment->amount_berbagi, 0, ',', '.') }}</td>
                                <td class="px-6 py-3">Rp {{ number_format((float) $payment->amount_masjid, 0, ',', '.') }}</td>
                                <td class="px-6 py-3">
                                    @if ($payment->isVerified())
                                        <span class="rounded-md bg-[#10B981]/10 px-2 py-1 text-[10px] font-bold text-[#10B981]">TERVERIFIKASI</span>
                                    @else
                                        <span class="rounded-md bg-[#E8863A]/10 px-2 py-1 text-[10px] font-bold text-[#E8863A]">MENUNGGU</span>
                                    @endif
                                </td>
                                <td class="px-6 py-3">
                                    @if ($payment->isPending())
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="{{ route('student.finance.index', ['edit' => $payment->id]) }}"
                                               class="rounded-md border border-[#304970]/30 px-3 py-1.5 text-[11px] font-semibold text-[#304970] transition hover:bg-[#304970] hover:text-white">
                                                Edit
                                            </a>
                                            <form method="POST" action="{{ route('student.infaq.destroy', $payment) }}"
                                                  data-confirm-form
                                                  data-confirm-title="Hapus laporan infaq?"
                                                  data-confirm-message="Laporan infaq tanggal {{ $payment->payment_date?->format('d/m/Y') }} akan dihapus permanen."
                                                  data-confirm-label="Ya, Hapus"
                                                  data-confirm-tone="red">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-md border border-[#EF4444]/30 px-3 py-1.5 text-[11px] font-semibold text-[#EF4444] transition hover:bg-[#EF4444] hover:text-white">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <p class="text-right text-[10px] text-[#6B7C96]">Terkunci</p>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr class="border-t border-[#E2E8F0]">
                                <td colspan="5" class="px-6 py-10 text-center text-[12px] text-[#6B7C96]">Belum ada catatan infaq.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-6 overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
        <div class="border-b border-[#E2E8F0] px-6 py-4">
            <h2 class="text-[14px] font-bold text-[#1E2B49]">Riwayat Kas Saya</h2>
            <p class="mt-0.5 text-[11px] text-[#6B7C96]">Pembayaran uang kas mingguan Anda.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-[12px]">
                <thead>
                    <tr class="bg-[#F1F4F8] text-[10px] uppercase tracking-wide text-[#6B7C96]">
                        <th class="px-6 py-3 font-bold">Tahun Ajaran</th>
                        <th class="px-6 py-3 font-bold">Minggu</th>
                        <th class="px-6 py-3 font-bold">Tanggal</th>
                        <th class="px-6 py-3 font-bold">Jumlah</th>
                        <th class="px-6 py-3 font-bold">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cashPayments as $payment)
                        <tr class="border-t border-[#E2E8F0] text-[#1E2B49]">
                            <td class="px-6 py-3">{{ $payment->academic_year }}</td>
                            <td class="px-6 py-3 font-semibold">Minggu {{ $payment->week_number }}</td>
                            <td class="px-6 py-3">{{ $payment->payment_date?->format('d/m/Y') }}</td>
                            <td class="px-6 py-3 font-semibold">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                            <td class="px-6 py-3">
                                @if ($payment->status === \App\Models\CashPayment::STATUS_PAID)
                                    <span class="rounded-md bg-[#10B981]/10 px-2 py-1 text-[10px] font-bold text-[#10B981]">LUNAS</span>
                                @else
                                    <span class="rounded-md bg-[#EF4444]/10 px-2 py-1 text-[10px] font-bold text-[#EF4444]">BELUM</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr class="border-t border-[#E2E8F0]">
                            <td colspan="5" class="px-6 py-10 text-center text-[12px] text-[#6B7C96]">Belum ada catatan kas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.getElementById('infaq-form');

            if (!form || !window.confirmAction) {
                return;
            }

            const rupiah = (value) => 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
            const formatDate = (value) => value ? value.split('-').reverse().join('/') : '-';

            form.addEventListener('submit', async (event) => {
                const berbagi = parseFloat(form.querySelector('[name="amount_berbagi"]')?.value || 0) || 0;
                const masjid = parseFloat(form.querySelector('[name="amount_masjid"]')?.value || 0) || 0;

                if (berbagi + masjid <= 0) {
                    return;
                }

                event.preventDefault();

                const isEdit = form.dataset.mode === 'edit';
                const date = form.querySelector('[name="payment_date"]')?.value || '';

                const confirmed = await window.confirmAction({
                    title: isEdit ? 'Simpan perubahan infaq?' : 'Kirim laporan infaq?',
                    message: isEdit
                        ? 'Perubahan akan tetap menunggu verifikasi bendahara.'
                        : 'Laporan akan menunggu verifikasi bendahara.',
                    details: [
                        { label: 'Tanggal', value: formatDate(date) },
                        { label: 'Berbagi', value: rupiah(berbagi) },
                        { label: 'Masjid', value: rupiah(masjid) },
                        { label: 'Total', value: rupiah(berbagi + masjid) },
                    ],
                    confirmLabel: isEdit ? 'Ya, Simpan' : 'Ya, Kirim',
                    tone: 'orange',
                });

                if (confirmed) {
                    form.submit();
                }
            });
        })();
    </script>
@endpush
