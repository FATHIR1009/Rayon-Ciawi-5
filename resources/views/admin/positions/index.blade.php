@extends('layouts.dashboard')

@section('title', 'Struktur Organisasi')
@section('heading', 'Struktur Organisasi')
@section('subheading', 'Kelola jabatan pengurus rayon dan jumlah anggotanya')

@section('content')
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="xl:col-span-1">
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

            <div class="mt-4 rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-sm">
                <h2 class="text-[14px] font-bold text-[#1E2B49]">Bagan Ringkas</h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">Jumlah anggota per jabatan.</p>
                <div class="mt-4 space-y-2.5">
                    @foreach ($positions->sortByDesc('students_count')->take(5) as $position)
                        <div class="flex items-center justify-between gap-3">
                            <span class="truncate text-[12px] font-semibold text-[#1E2B49]">{{ $position->name }}</span>
                            <span class="shrink-0 rounded-md bg-[#304970]/10 px-2 py-0.5 text-[10px] font-bold text-[#304970]">{{ $position->students_count }} siswa</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm xl:col-span-2">
            <div class="border-b border-[#E2E8F0] px-6 py-4">
                <h2 class="text-[14px] font-bold text-[#1E2B49]">Daftar Jabatan</h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">Total {{ $positions->count() }} jabatan terdaftar.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[520px] text-left text-[12px]">
                    <thead>
                        <tr class="bg-[#F1F4F8] text-[10px] uppercase tracking-wide text-[#6B7C96]">
                            <th class="px-6 py-3 font-bold">Jabatan</th>
                            <th class="px-6 py-3 font-bold">Anggota</th>
                            <th class="px-6 py-3 text-right font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($positions as $position)
                            <tr class="border-t border-[#E2E8F0] text-[#1E2B49]">
                                <td class="px-6 py-3 font-semibold">{{ $position->name }}</td>
                                <td class="px-6 py-3">{{ $position->students_count }} siswa</td>
                                <td class="px-6 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.positions.index', ['edit' => $position->id]) }}"
                                           class="rounded-md border border-[#E2E8F0] px-3 py-1.5 text-[11px] font-semibold text-[#304970] transition hover:border-[#304970]">Edit</a>
                                        <form method="POST" action="{{ route('admin.positions.destroy', $position) }}"
                                              data-confirm-form
                                              data-confirm-title="Hapus jabatan?"
                                              data-confirm-message="Jabatan {{ $position->name }} akan dihapus permanen."
                                              data-confirm-label="Ya, Hapus"
                                              data-confirm-tone="red">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-md border border-[#EF4444]/30 px-3 py-1.5 text-[11px] font-semibold text-[#EF4444] transition hover:bg-[#EF4444] hover:text-white">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="border-t border-[#E2E8F0]">
                                <td colspan="3" class="px-6 py-10 text-center text-[12px] text-[#6B7C96]">Belum ada jabatan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
