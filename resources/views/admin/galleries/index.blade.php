@extends('layouts.dashboard')

@section('title', 'Galeri Kegiatan')
@section('heading', 'Galeri Kegiatan')
@section('subheading', 'Kelola foto kegiatan yang tampil di halaman utama')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <p class="text-[12px] text-[#6B7C96]">
            <span class="font-bold text-[#1E2B49]">{{ $items->total() }}</span> foto kegiatan tersimpan.
        </p>
        <a href="{{ route('admin.galleries.create') }}"
           class="rounded-lg bg-[#E8863A] px-4 py-2 text-[12px] font-bold text-white transition hover:bg-[#d9772e]">
            + Tambah Foto
        </a>
    </div>

    @if ($items->isEmpty())
        <div class="rounded-xl border border-dashed border-[#E2E8F0] bg-white px-6 py-12 text-center">
            <p class="text-[13px] font-semibold text-[#1E2B49]">Belum ada foto kegiatan.</p>
            <p class="mt-1 text-[12px] text-[#6B7C96]">Tambahkan foto pertama agar tampil pada galeri halaman utama.</p>
        </div>
    @else
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($items as $item)
                <article class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
                    <div class="aspect-[4/3] overflow-hidden bg-[#F1F4F8]">
                        <img src="{{ $item->imageUrl() }}" alt="{{ $item->title }}"
                             class="h-full w-full object-cover">
                    </div>

                    <div class="p-5">
                        <span class="inline-block rounded-md bg-[#E8863A]/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-[#E8863A]">
                            {{ $item->activity_date->locale('id')->translatedFormat('d F Y') }}
                        </span>
                        <h2 class="mt-2.5 text-[14px] font-bold text-[#1E2B49]">{{ $item->title }}</h2>
                        <p class="mt-1 text-[12px] leading-relaxed text-[#6B7C96]">
                            {{ \Illuminate\Support\Str::limit($item->description, 130) }}
                        </p>

                        <div class="mt-4 flex items-center gap-2 border-t border-[#E2E8F0] pt-3">
                            <a href="{{ route('admin.galleries.edit', $item) }}"
                               class="rounded-md border border-[#E2E8F0] px-3 py-1.5 text-[11px] font-semibold text-[#304970] transition hover:border-[#304970]">Edit</a>
                            <form method="POST" action="{{ route('admin.galleries.destroy', $item) }}"
                                  class="ml-auto"
                                  data-confirm-form
                                  data-confirm-title="Hapus foto kegiatan?"
                                  data-confirm-message="Foto {{ $item->title }} akan dihapus dari galeri halaman utama."
                                  data-confirm-label="Ya, Hapus"
                                  data-confirm-tone="red">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="rounded-md border border-[#EF4444]/30 px-3 py-1.5 text-[11px] font-semibold text-[#EF4444] transition hover:bg-[#EF4444] hover:text-white">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $items->links() }}
        </div>
    @endif
@endsection
