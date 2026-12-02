@extends('layouts.dashboard')

@section('title', 'Data Siswa')
@section('heading', 'Data Siswa')
@section('subheading', 'Kelola data dan akun login siswa Rayon Ciawi 5')

@section('content')
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @include('layouts.partials.stat-card', [
            'label' => 'Total Siswa',
            'value' => $stats['total'],
            'hint' => 'Siswa aktif terdaftar',
            'tone' => 'navy',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Total Kelas',
            'value' => $stats['classes'],
            'hint' => 'Kelas yang terwakili',
            'tone' => 'orange',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Pengurus',
            'value' => $stats['officers'],
            'hint' => 'Siswa dengan jabatan',
            'tone' => 'green',
        ])
        @include('layouts.partials.stat-card', [
            'label' => 'Kas Belum Lunas',
            'value' => $stats['unpaid'],
            'hint' => 'Catatan tahun ajaran ini',
            'tone' => 'red',
        ])
    </div>

    <div class="mt-6 overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] px-6 py-4">
            <div>
                <h2 class="text-[14px] font-bold text-[#1E2B49]">Daftar Siswa</h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">Cari berdasarkan nama atau NIS, lalu saring per kelas dan jabatan.</p>
            </div>
            <a href="{{ route('admin.students.create') }}"
               class="rounded-lg bg-[#E8863A] px-4 py-2 text-[12px] font-bold text-white transition hover:bg-[#d9772e]">
                + Tambah Siswa
            </a>
        </div>

        <form method="GET" action="{{ route('admin.students.index') }}" class="grid grid-cols-1 gap-3 border-b border-[#E2E8F0] bg-[#F1F4F8]/60 px-6 py-4 sm:grid-cols-2 lg:grid-cols-4">
            <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama atau NIS..."
                   class="h-[38px] rounded-lg border border-[#E2E8F0] bg-white px-3 text-[12px] text-[#1E2B49] outline-none focus:border-[#E8863A]">

            <select name="class" class="h-[38px] rounded-lg border border-[#E2E8F0] bg-white px-3 text-[12px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                <option value="">Semua kelas</option>
                @foreach ($classes as $classOption)
                    <option value="{{ $classOption }}" @selected($class === $classOption)>{{ $classOption }}</option>
                @endforeach
            </select>

            <select name="position" class="h-[38px] rounded-lg border border-[#E2E8F0] bg-white px-3 text-[12px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                <option value="">Semua jabatan</option>
                @foreach ($positions as $position)
                    <option value="{{ $position->id }}" @selected($positionId === $position->id)>{{ $position->name }}</option>
                @endforeach
            </select>

            <div class="flex gap-2">
                <button type="submit" class="h-[38px] flex-1 rounded-lg bg-[#304970] px-4 text-[12px] font-bold text-white transition hover:bg-[#1E2B49]">Terapkan</button>
                <a href="{{ route('admin.students.index') }}" class="flex h-[38px] items-center rounded-lg border border-[#E2E8F0] bg-white px-3 text-[12px] font-semibold text-[#6B7C96] hover:text-[#1E2B49]">Reset</a>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-left text-[12px]">
                <thead>
                    <tr class="bg-[#F1F4F8] text-[10px] uppercase tracking-wide text-[#6B7C96]">
                        <th class="px-6 py-3 font-bold">Siswa</th>
                        <th class="px-6 py-3 font-bold">NIS</th>
                        <th class="px-6 py-3 font-bold">Kelas</th>
                        <th class="px-6 py-3 font-bold">Jabatan</th>
                        <th class="px-6 py-3 text-right font-bold">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        <tr class="border-t border-[#E2E8F0] text-[#1E2B49]">
                            <td class="px-6 py-3">
                                <div class="flex items-center gap-3">
                                    @if ($student->avatar)
                                        <img src="{{ Storage::disk('public')->url($student->avatar) }}" alt="{{ $student->name }}"
                                             class="h-9 w-9 rounded-full object-cover">
                                    @else
                                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#304970] text-[11px] font-bold uppercase text-white">
                                            {{ Str::substr($student->name, 0, 1) }}
                                        </span>
                                    @endif
                                    <div>
                                        <p class="font-semibold">{{ $student->name }}</p>
                                        <p class="text-[11px] text-[#6B7C96]">{{ $student->bio ?: 'Siswa Rayon Ciawi 5' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-3 font-medium">{{ $student->nis }}</td>
                            <td class="px-6 py-3">{{ $student->class }}</td>
                            <td class="px-6 py-3">
                                <span class="rounded-md bg-[#304970]/10 px-2 py-1 text-[10px] font-semibold text-[#304970]">
                                    {{ $student->position?->name ?? 'Anggota' }}
                                </span>
                            </td>
                            <td class="px-6 py-3">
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
                            </td>
                        </tr>
                    @empty
                        <tr class="border-t border-[#E2E8F0]">
                            <td colspan="5" class="px-6 py-10 text-center text-[12px] text-[#6B7C96]">
                                Tidak ada siswa yang cocok dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($students->hasPages())
            <div class="border-t border-[#E2E8F0] px-6 py-4">
                {{ $students->links() }}
            </div>
        @endif
    </div>
@endsection
