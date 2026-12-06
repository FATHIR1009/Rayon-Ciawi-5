@extends('layouts.dashboard')

@section('title', 'Struktur Anggota')
@section('heading', 'Struktur Anggota')
@section('subheading', 'Kelola jabatan dan tetapkan anggota rayon. Jabatan Bendahara dan Sekretaris diatur oleh admin.')

@section('content')
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-1">
            <div class="rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-sm">
                <h2 class="text-[14px] font-bold text-[#1E2B49]">
                    {{ $editing ? 'Edit Jabatan' : 'Tambah Jabatan' }}
                </h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">
                    {{ $editing ? 'Perbarui nama jabatan yang dipilih.' : 'Buat jabatan baru untuk struktur rayon.' }}
                </p>

                <form method="POST"
                      action="{{ $editing ? route('secretary.structure.update', $editing) : route('secretary.structure.store') }}"
                      class="mt-5">
                    @csrf
                    @if ($editing)
                        @method('PUT')
                    @endif

                    <label for="name" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Nama Jabatan</label>
                    <input type="text" id="name" name="name" maxlength="50" required
                           value="{{ old('name', $editing?->name) }}"
                           placeholder="Contoh: Kedutaan Kebersihan"
                           class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                    @error('name')
                        <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                    @enderror

                    <div class="mt-5 flex gap-2">
                        <button type="submit" class="flex-1 rounded-lg bg-[#E8863A] px-4 py-2 text-[12px] font-bold text-white transition hover:bg-[#d9772e]">
                            {{ $editing ? 'Simpan Perubahan' : 'Tambah Jabatan' }}
                        </button>
                        @if ($editing)
                            <a href="{{ route('secretary.structure.index') }}" class="flex items-center rounded-lg border border-[#E2E8F0] px-4 text-[12px] font-semibold text-[#6B7C96] hover:text-[#1E2B49]">Batal</a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-[14px] font-bold text-[#1E2B49]">Daftar Jabatan</h2>
                    <span class="rounded-full bg-[#6366F1]/10 px-2.5 py-1 text-[10px] font-bold text-[#6366F1]">Sekretaris</span>
                </div>

                <div class="mt-4 space-y-2">
                    @forelse ($positions as $position)
                        <div class="flex items-center gap-2 rounded-lg border border-[#E2E8F0] px-3 py-2">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[12px] font-semibold text-[#1E2B49]">{{ $position->name }}</p>
                                <p class="text-[10px] text-[#6B7C96]">{{ $position->students_count }} anggota</p>
                            </div>

                            @if ($position->isAdminControlled())
                                <span class="rounded-md bg-[#10B981]/10 px-2 py-1 text-[9px] font-bold uppercase tracking-wide text-[#10B981]">Admin</span>
                            @else
                                <a href="{{ route('secretary.structure.index', ['edit' => $position->id]) }}"
                                   class="rounded-md border border-[#E2E8F0] px-2 py-1 text-[10px] font-semibold text-[#304970] transition hover:border-[#304970]">Edit</a>
                                <form method="POST" action="{{ route('secretary.structure.destroy', $position) }}"
                                      data-confirm-form
                                      data-confirm-title="Hapus jabatan?"
                                      data-confirm-message="Jabatan {{ $position->name }} akan dihapus permanen."
                                      data-confirm-label="Ya, Hapus"
                                      data-confirm-tone="red">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-md border border-[#EF4444]/30 px-2 py-1 text-[10px] font-semibold text-[#EF4444] transition hover:bg-[#EF4444] hover:text-white">Hapus</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="rounded-lg border border-dashed border-[#E2E8F0] px-3 py-6 text-center text-[11px] text-[#6B7C96]">Belum ada jabatan.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-[#10B981]/30 bg-[#10B981]/5 p-5">
                <p class="text-[12px] font-bold text-[#1E2B49]">Catatan</p>
                <p class="mt-1 text-[11px] leading-relaxed text-[#6B7C96]">
                    Jabatan Bendahara dan Sekretaris hanya dapat diatur oleh admin. Role akun otomatis mengikuti jabatan yang dipilih.
                </p>
            </div>
        </div>

        <div class="space-y-4 xl:col-span-2">
            <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] px-6 py-4">
                    <div>
                        <h2 class="text-[14px] font-bold text-[#1E2B49]">Anggota & Jabatan</h2>
                        <p class="mt-0.5 text-[11px] text-[#6B7C96]">Pilih jabatan untuk setiap anggota, lalu simpan.</p>
                    </div>
                    <input type="search" placeholder="Cari nama, NIS, atau kelas..."
                           data-member-search
                           class="h-[38px] w-full max-w-[260px] rounded-lg border border-[#E2E8F0] bg-white px-3 text-[12px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                </div>

                <div class="divide-y divide-[#E2E8F0]" data-member-list>
                    @forelse ($students as $student)
                        @php
                            $isAdminControlled = $student->position?->isAdminControlled() ?? false;
                        @endphp
                        <div class="flex flex-wrap items-center gap-3 px-6 py-3"
                             data-member-row
                             data-search-text="{{ strtolower($student->name.' '.$student->nis.' '.$student->class) }}">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[13px] font-semibold text-[#1E2B49]">{{ $student->name }}</p>
                                <p class="text-[10px] text-[#6B7C96]">{{ $student->nis }} &middot; {{ $student->class }}</p>
                            </div>

                            @if ($isAdminControlled)
                                <div class="flex items-center gap-2">
                                    <span class="rounded-md bg-[#10B981]/10 px-2.5 py-1.5 text-[11px] font-semibold text-[#10B981]">{{ $student->position->name }}</span>
                                    <span class="rounded-md border border-[#E2E8F0] px-2.5 py-1.5 text-[10px] font-semibold text-[#6B7C96]">Diatur admin</span>
                                </div>
                            @else
                                <form method="POST" action="{{ route('secretary.structure.members.update', $student) }}"
                                      class="flex items-center gap-2">
                                    @csrf
                                    @method('PUT')
                                    <select name="position_id"
                                            class="h-[38px] w-[190px] rounded-lg border border-[#E2E8F0] bg-white px-2.5 text-[12px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                                        <option value="">Anggota (tanpa jabatan)</option>
                                        @foreach ($assignablePositions as $position)
                                            <option value="{{ $position->id }}" @selected($student->position_id === $position->id)>{{ $position->name }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="rounded-lg bg-[#304970] px-3 py-2 text-[11px] font-bold text-white transition hover:bg-[#243a5a]">Simpan</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="px-6 py-10 text-center text-[12px] text-[#6B7C96]">Belum ada anggota.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-member-search]').forEach((input) => {
            const list = document.querySelector('[data-member-list]');
            const rows = Array.from(document.querySelectorAll('[data-member-row]'));

            input.addEventListener('input', () => {
                const term = input.value.trim().toLowerCase();

                rows.forEach((row) => {
                    row.classList.toggle('hidden', term !== '' && ! row.dataset.searchText.includes(term));
                });
            });

            if (list) {
                list.addEventListener('submit', (event) => {
                    const button = event.target.querySelector('button[type="submit"]');
                    if (button) {
                        button.disabled = true;
                        button.textContent = 'Menyimpan...';
                    }
                });
            }
        });
    </script>
@endpush
