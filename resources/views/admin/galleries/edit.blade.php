@extends('layouts.dashboard')

@section('title', 'Edit Foto Galeri')
@section('heading', 'Edit Foto Galeri')
@section('subheading', 'Perbarui judul, tanggal, deskripsi, atau foto kegiatan')

@section('content')
    <div class="rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-sm">
        <form method="POST" action="{{ route('admin.galleries.update', $item) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            @include('admin.galleries._form')

            <div class="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-[#E2E8F0] pt-5">
                <a href="{{ route('admin.galleries.index') }}"
                   class="rounded-lg border border-[#E2E8F0] px-4 py-2 text-[12px] font-semibold text-[#6B7C96] transition hover:text-[#1E2B49]">Batal</a>
                <button type="submit"
                        class="rounded-lg bg-[#E8863A] px-5 py-2 text-[12px] font-bold text-white transition hover:bg-[#d9772e]">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
@endsection
