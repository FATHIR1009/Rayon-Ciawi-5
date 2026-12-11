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

            <select name="kelas" class="h-[38px] rounded-lg border border-[#E2E8F0] bg-white px-3 text-[12px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                <option value="">Semua kelas</option>
                @foreach ($classGroups as $major => $levels)
                    <optgroup label="{{ $major }}">
                        @foreach ($levels as $level)
                            <option value="{{ $major }}|{{ $level }}" @selected($kelas === $major.'|'.$level)>{{ $major }} {{ $level }}</option>
                        @endforeach
                    </optgroup>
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

        <x-data-table
            id="students-table"
            :url="route('admin.students.data')"
            :filters="$filters"
            :columns="[
                ['label' => 'Siswa', 'data' => 'student_cell', 'orderable' => false],
                ['label' => 'NIS', 'data' => 'nis'],
                ['label' => 'Kelas', 'data' => 'class'],
                ['label' => 'Jabatan', 'data' => 'position_name', 'orderable' => false],
                ['label' => 'Aksi', 'data' => 'actions', 'orderable' => false, 'className' => 'text-right'],
            ]"
            :page-length="10"
            class="students-data-table min-w-[820px]"
        />
    </div>
@endsection
