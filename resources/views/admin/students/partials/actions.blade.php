<div class="flex items-center justify-end gap-2">
    <a href="{{ route('admin.students.edit', $student) }}"
       class="rounded-md border border-[#E2E8F0] px-3 py-1.5 text-[11px] font-semibold text-[#304970] transition hover:border-[#304970]">Edit</a>
    <form method="POST" action="{{ route('admin.students.destroy', $student) }}"
          data-confirm-form
          data-confirm-title="Arsipkan siswa?"
          data-confirm-message="Data {{ $student->name }} akan diarsipkan dan akun login siswa dinonaktifkan."
          data-confirm-label="Ya, Arsipkan"
          data-confirm-tone="red">
        @csrf
        @method('DELETE')
        <button type="submit" class="rounded-md border border-[#EF4444]/30 px-3 py-1.5 text-[11px] font-semibold text-[#EF4444] transition hover:bg-[#EF4444] hover:text-white">Hapus</button>
    </form>
</div>
