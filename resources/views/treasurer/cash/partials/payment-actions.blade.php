<form method="POST" action="{{ route('treasurer.cash.destroy', $payment) }}" class="flex justify-end"
      data-confirm-form
      data-confirm-title="Hapus catatan kas?"
      data-confirm-message="Kas {{ $payment->student?->name ?? 'siswa' }} minggu ke-{{ $payment->week_number }} akan dihapus permanen."
      data-confirm-label="Ya, Hapus"
      data-confirm-tone="red">
    @csrf
    @method('DELETE')
    <button type="submit" class="rounded-md border border-[#EF4444]/30 px-3 py-1.5 text-[11px] font-semibold text-[#EF4444] transition hover:bg-[#EF4444] hover:text-white">Hapus</button>
</form>
