@extends('layouts.dashboard')

@section('title', 'Struktur Organisasi')
@section('heading', 'Struktur Organisasi')
@section('subheading', 'Lihat susunan pengurus rayon. Admin mengatur jabatan Bendahara dan Sekretaris.')

@section('content')
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-1">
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

            <div class="rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-sm">
                <h2 class="text-[14px] font-bold text-[#1E2B49]">Bagan Ringkas</h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">Jumlah anggota per jabatan.</p>
                <div class="mt-4 space-y-2.5">
                    @foreach ($positions->sortByDesc('students_count')->take(6) as $position)
                        <div class="flex items-center justify-between gap-3">
                            <span class="truncate text-[12px] font-semibold text-[#1E2B49]">{{ $position->name }}</span>
                            <span class="shrink-0 rounded-md bg-[#304970]/10 px-2 py-0.5 text-[10px] font-bold text-[#304970]">{{ $position->students_count }} siswa</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="space-y-4 xl:col-span-2">
            @forelse ($positions as $position)
                <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-3">
                        <div class="flex items-center gap-2">
                            <h2 class="text-[13px] font-bold text-[#1E2B49]">{{ $position->name }}</h2>
                            @if ($position->isAdminControlled())
                                <span class="rounded-full bg-[#10B981]/10 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide text-[#10B981]">Admin</span>
                            @endif
                        </div>
                        <span class="rounded-md bg-[#E8863A]/10 px-2 py-1 text-[10px] font-bold text-[#E8863A]">{{ $position->students_count }} anggota</span>
                    </div>

                    <div class="flex flex-wrap gap-1.5 px-6 py-4">
                        @forelse ($position->students as $student)
                            <span class="rounded-md bg-[#304970]/10 px-2.5 py-1 text-[11px] font-semibold text-[#304970]">{{ $student->name }}</span>
                        @empty
                            <span class="text-[11px] italic text-[#6B7C96]">Belum ada anggota pada jabatan ini.</span>
                        @endforelse
                    </div>
                </div>
            @empty
                <div class="rounded-xl border border-dashed border-[#E2E8F0] bg-white px-6 py-14 text-center">
                    <p class="text-[13px] font-semibold text-[#1E2B49]">Belum ada jabatan.</p>
                    <p class="mt-1 text-[11px] text-[#6B7C96]">Struktur anggota akan tampil setelah Sekretaris menyusunnya.</p>
                </div>
            @endforelse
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
    </script>
@endpush
