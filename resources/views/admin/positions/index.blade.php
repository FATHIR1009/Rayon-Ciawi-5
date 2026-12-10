@extends('layouts.dashboard')

@section('title', 'Struktur Organisasi')
@section('heading', 'Struktur Organisasi')
@section('subheading', 'Kelola jabatan dan anggota rayon. Admin juga menetapkan Bendahara dan Sekretaris.')

@section('content')
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-1">
            {{-- Form tambah atau ubah nama jabatan umum. --}}
            <div class="rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-sm">
                <h2 class="text-[14px] font-bold text-[#1E2B49]">
                    {{ $editing ? 'Edit Jabatan' : 'Tambah Jabatan' }}
                </h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">
                    {{ $editing ? 'Perbarui nama jabatan yang dipilih.' : 'Buat jabatan baru untuk struktur rayon.' }}
                </p>

                <form method="POST"
                      action="{{ $editing ? route('admin.positions.update', $editing) : route('admin.positions.store') }}"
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
                            <a href="{{ route('admin.positions.index') }}" class="flex items-center rounded-lg border border-[#E2E8F0] px-4 text-[12px] font-semibold text-[#6B7C96] hover:text-[#1E2B49]">Batal</a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-[14px] font-bold text-[#1E2B49]">Atur Bendahara</h2>
                        <p class="mt-0.5 text-[11px] text-[#6B7C96]">Pilih maksimal 2 siswa sebagai Bendahara.</p>
                    </div>
                    <span class="rounded-full bg-[#10B981]/10 px-2.5 py-1 text-[10px] font-bold text-[#10B981]">Admin</span>
                </div>

                <form method="POST" action="{{ route('admin.positions.bendahara') }}" class="mt-5"
                      data-admin-position-form data-limit="2" data-label="Bendahara">
                    @csrf
                    @method('PUT')

                    {{-- Kolom pencarian siswa khusus panel Bendahara. --}}
                    <div class="mt-5">
                        <input type="search" data-student-search placeholder="Cari nama, NIS, atau kelas..."
                               aria-label="Cari siswa untuk Bendahara"
                               class="h-[38px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[12px] text-[#1E2B49] outline-none focus:border-[#10B981]">
                    </div>

                    <div class="mt-2 max-h-[300px] space-y-1 overflow-y-auto rounded-lg border border-[#E2E8F0] bg-[#F1F4F8]/50 p-2">
                        @forelse ($students as $student)
                            {{-- Simpan kata kunci (nama, NIS, kelas) untuk filter pencarian di browser. --}}
                            <label class="flex cursor-pointer items-center gap-2 rounded-md px-2 py-2 hover:bg-white"
                                   data-student-option
                                   data-search="{{ \Illuminate\Support\Str::lower($student->name.' '.$student->nis.' '.$student->class) }}">
                                <input type="checkbox" name="bendahara_ids[]" value="{{ $student->id }}"
                                       @checked(in_array($student->id, $bendaharaIds, true))
                                       class="h-4 w-4 rounded border-[#E2E8F0] text-[#10B981] focus:ring-[#10B981]">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-[12px] font-semibold text-[#1E2B49]">{{ $student->name }}</span>
                                    <span class="block text-[10px] text-[#6B7C96]">{{ $student->nis }} &middot; {{ $student->class }}</span>
                                </span>
                                <span class="shrink-0 text-[10px] text-[#6B7C96]">{{ $student->position?->name ?? 'Anggota' }}</span>
                            </label>
                        @empty
                            <p class="px-2 py-3 text-center text-[11px] text-[#6B7C96]">Belum ada siswa.</p>
                        @endforelse

                        {{-- Ditampilkan oleh JavaScript bila pencarian tidak menemukan siswa. --}}
                        <p data-student-empty class="hidden px-2 py-3 text-center text-[11px] text-[#6B7C96]">Tidak ada siswa yang cocok.</p>
                    </div>

                    @error('bendahara_ids')
                        <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                    @enderror
                    @error('bendahara_ids.*')
                        <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                    @enderror

                    <p class="mt-3 text-[11px] text-[#6B7C96]" data-selection-hint>
                        {{ count($bendaharaIds) }} dari 2 Bendahara dipilih.
                    </p>

                    <button type="submit" class="mt-4 w-full rounded-lg bg-[#10B981] px-4 py-2 text-[12px] font-bold text-white transition hover:bg-[#0f9f74]">
                        Simpan Bendahara
                    </button>
                </form>
            </div>

            <div class="rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-[14px] font-bold text-[#1E2B49]">Atur Sekretaris</h2>
                        <p class="mt-0.5 text-[11px] text-[#6B7C96]">Pilih maksimal 2 siswa sebagai Sekretaris.</p>
                    </div>
                    <span class="rounded-full bg-[#6366F1]/10 px-2.5 py-1 text-[10px] font-bold text-[#6366F1]">Admin</span>
                </div>

                <form method="POST" action="{{ route('admin.positions.sekretaris') }}" class="mt-5"
                      data-admin-position-form data-limit="2" data-label="Sekretaris">
                    @csrf
                    @method('PUT')

                    {{-- Kolom pencarian siswa khusus panel Sekretaris. --}}
                    <div class="mt-5">
                        <input type="search" data-student-search placeholder="Cari nama, NIS, atau kelas..."
                               aria-label="Cari siswa untuk Sekretaris"
                               class="h-[38px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[12px] text-[#1E2B49] outline-none focus:border-[#6366F1]">
                    </div>

                    <div class="mt-2 max-h-[300px] space-y-1 overflow-y-auto rounded-lg border border-[#E2E8F0] bg-[#F1F4F8]/50 p-2">
                        @forelse ($students as $student)
                            {{-- Simpan kata kunci (nama, NIS, kelas) untuk filter pencarian di browser. --}}
                            <label class="flex cursor-pointer items-center gap-2 rounded-md px-2 py-2 hover:bg-white"
                                   data-student-option
                                   data-search="{{ \Illuminate\Support\Str::lower($student->name.' '.$student->nis.' '.$student->class) }}">
                                <input type="checkbox" name="sekretaris_ids[]" value="{{ $student->id }}"
                                       @checked(in_array($student->id, $sekretarisIds, true))
                                       class="h-4 w-4 rounded border-[#E2E8F0] text-[#6366F1] focus:ring-[#6366F1]">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-[12px] font-semibold text-[#1E2B49]">{{ $student->name }}</span>
                                    <span class="block text-[10px] text-[#6B7C96]">{{ $student->nis }} &middot; {{ $student->class }}</span>
                                </span>
                                <span class="shrink-0 text-[10px] text-[#6B7C96]">{{ $student->position?->name ?? 'Anggota' }}</span>
                            </label>
                        @empty
                            <p class="px-2 py-3 text-center text-[11px] text-[#6B7C96]">Belum ada siswa.</p>
                        @endforelse

                        {{-- Ditampilkan oleh JavaScript bila pencarian tidak menemukan siswa. --}}
                        <p data-student-empty class="hidden px-2 py-3 text-center text-[11px] text-[#6B7C96]">Tidak ada siswa yang cocok.</p>
                    </div>

                    @error('sekretaris_ids')
                        <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                    @enderror
                    @error('sekretaris_ids.*')
                        <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                    @enderror

                    <p class="mt-3 text-[11px] text-[#6B7C96]" data-selection-hint>
                        {{ count($sekretarisIds) }} dari 2 Sekretaris dipilih.
                    </p>

                    <button type="submit" class="mt-4 w-full rounded-lg bg-[#6366F1] px-4 py-2 text-[12px] font-bold text-white transition hover:bg-[#4f46e5]">
                        Simpan Sekretaris
                    </button>
                </form>
            </div>
        </div>

        <div class="space-y-4 xl:col-span-2">
            {{-- Daftar jabatan umum dengan aksi edit dan hapus. --}}
            <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
                <div class="flex items-center justify-between gap-3 border-b border-[#E2E8F0] px-6 py-4">
                    <div>
                        <h2 class="text-[14px] font-bold text-[#1E2B49]">Daftar Jabatan</h2>
                        <p class="mt-0.5 text-[11px] text-[#6B7C96]">Jabatan umum dapat diubah atau dihapus. Bendahara dan Sekretaris diatur lewat panel khusus.</p>
                    </div>
                    <span class="shrink-0 rounded-md bg-[#E8863A]/10 px-2 py-1 text-[10px] font-bold text-[#E8863A]">{{ $positions->count() }} jabatan</span>
                </div>

                <div class="divide-y divide-[#E2E8F0]">
                    @forelse ($positions as $position)
                        <div class="flex items-center gap-2 px-6 py-3">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[12px] font-semibold text-[#1E2B49]">{{ $position->name }}</p>
                                <p class="text-[10px] text-[#6B7C96]">{{ $position->students_count }} anggota</p>
                            </div>

                            @if ($position->isAdminControlled())
                                <span class="rounded-md bg-[#10B981]/10 px-2 py-1 text-[9px] font-bold uppercase tracking-wide text-[#10B981]">Admin</span>
                            @else
                                <a href="{{ route('admin.positions.index', ['edit' => $position->id]) }}"
                                   class="rounded-md border border-[#E2E8F0] px-2 py-1 text-[10px] font-semibold text-[#304970] transition hover:border-[#304970]">Edit</a>
                                <form method="POST" action="{{ route('admin.positions.destroy', $position) }}"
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
                        <p class="px-6 py-10 text-center text-[12px] text-[#6B7C96]">Belum ada jabatan.</p>
                    @endforelse
                </div>
            </div>

            {{-- Penugasan setiap anggota ke jabatan umum. --}}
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
                             data-search-text="{{ \Illuminate\Support\Str::lower($student->name.' '.$student->nis.' '.$student->class) }}">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[13px] font-semibold text-[#1E2B49]">{{ $student->name }}</p>
                                <p class="text-[10px] text-[#6B7C96]">{{ $student->nis }} &middot; {{ $student->class }}</p>
                            </div>

                            @if ($isAdminControlled)
                                <div class="flex items-center gap-2">
                                    <span class="rounded-md bg-[#10B981]/10 px-2.5 py-1.5 text-[11px] font-semibold text-[#10B981]">{{ $student->position->name }}</span>
                                    <span class="rounded-md border border-[#E2E8F0] px-2.5 py-1.5 text-[10px] font-semibold text-[#6B7C96]">Diatur di panel</span>
                                </div>
                            @else
                                <form method="POST" action="{{ route('admin.positions.members.update', $student) }}"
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
        document.querySelectorAll('form[data-admin-position-form]').forEach((form) => {
            const limit = Number(form.dataset.limit || 2);
            const label = form.dataset.label || 'Anggota';
            const checkboxes = Array.from(form.querySelectorAll('input[type="checkbox"]'));
            const hint = form.querySelector('[data-selection-hint]');

            const refresh = () => {
                const checked = checkboxes.filter((checkbox) => checkbox.checked);

                checkboxes.forEach((checkbox) => {
                    checkbox.disabled = ! checkbox.checked && checked.length >= limit;
                });

                if (hint) {
                    hint.textContent = `${checked.length} dari ${limit} ${label} dipilih.`;
                }
            };

            checkboxes.forEach((checkbox) => checkbox.addEventListener('change', refresh));
            refresh();

            // Saring daftar siswa berdasarkan nama, NIS, atau kelas saat kotak pencarian diketik.
            const search = form.querySelector('[data-student-search]');
            const options = Array.from(form.querySelectorAll('[data-student-option]'));
            const emptyState = form.querySelector('[data-student-empty]');

            if (search) {
                search.addEventListener('input', () => {
                    const keyword = search.value.trim().toLowerCase();
                    let visible = 0;

                    options.forEach((option) => {
                        const matches = keyword === '' || (option.dataset.search || '').includes(keyword);

                        option.classList.toggle('hidden', ! matches);
                        visible += matches ? 1 : 0;
                    });

                    if (emptyState) {
                        emptyState.classList.toggle('hidden', visible > 0);
                    }
                });

                // Cegah tombol Enter menyimpan form saat admin masih mencari siswa.
                search.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                    }
                });
            }
        });

        // Saring daftar anggota pada kartu "Anggota & Jabatan".
        document.querySelectorAll('[data-member-search]').forEach((input) => {
            const list = document.querySelector('[data-member-list]');
            const rows = list ? Array.from(list.querySelectorAll('[data-member-row]')) : [];

            input.addEventListener('input', () => {
                const term = input.value.trim().toLowerCase();

                rows.forEach((row) => {
                    row.classList.toggle('hidden', term !== '' && ! (row.dataset.searchText || '').includes(term));
                });
            });
        });
    </script>
@endpush
