<div class="flex items-center justify-end gap-2">
    @if ($payment->isPending())
        <form method="POST" action="{{ route('treasurer.infaq.verify', $payment) }}"
              data-confirm-form
              data-confirm-title="Setujui infaq ini?"
              data-confirm-message="Pastikan data sudah sesuai sebelum disetujui."
              data-confirm-label="Ya, Setujui"
              data-confirm-tone="green"
              data-confirm-details="{{ json_encode([
                  ['label' => 'Siswa', 'value' => $payment->student?->name ?? '-'],
                  ['label' => 'Tanggal', 'value' => $payment->payment_date?->format('d/m/Y') ?? '-'],
                  ['label' => 'Berbagi', 'value' => 'Rp ' . number_format((float) $payment->amount_berbagi, 0, ',', '.')],
                  ['label' => 'Masjid', 'value' => 'Rp ' . number_format((float) $payment->amount_masjid, 0, ',', '.')],
              ]) }}">
            @csrf
            @method('PATCH')
            <button type="submit" class="rounded-md bg-[#10B981] px-3 py-1.5 text-[11px] font-semibold text-white transition hover:bg-[#0ea472]">
                Setujui
            </button>
        </form>
    @endif
    <form method="POST" action="{{ route('treasurer.infaq.destroy', $payment) }}"
          data-confirm-form
          data-confirm-title="Hapus catatan infaq?"
          data-confirm-message="Catatan infaq {{ $payment->student?->name ?? 'siswa' }} tanggal {{ $payment->payment_date?->format('d/m/Y') }} akan dihapus permanen."
          data-confirm-label="Ya, Hapus"
          data-confirm-tone="red">
        @csrf
        @method('DELETE')
        <button type="submit" class="rounded-md border border-[#EF4444]/30 px-3 py-1.5 text-[11px] font-semibold text-[#EF4444] transition hover:bg-[#EF4444] hover:text-white">Hapus</button>
    </form>
</div>
