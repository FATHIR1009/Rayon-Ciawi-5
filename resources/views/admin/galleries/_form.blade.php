@php
    $isEdit = isset($item);
@endphp

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="image" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Foto Kegiatan</label>

        @if ($isEdit)
            <div class="mb-3 aspect-[4/3] w-full max-w-[260px] overflow-hidden rounded-lg border border-[#E2E8F0] bg-[#F1F4F8]">
                <img src="{{ $item->imageUrl() }}" alt="{{ $item->title }}" class="h-full w-full object-cover">
            </div>
        @endif

        <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp"
               @if (! $isEdit) required @endif
               class="block w-full cursor-pointer rounded-lg border border-[#E2E8F0] bg-white px-3 py-2.5 text-[12px] text-[#6B7C96] file:mr-3 file:rounded-md file:border-0 file:bg-[#304970] file:px-3 file:py-1.5 file:text-[11px] file:font-semibold file:text-white hover:file:bg-[#1E2B49]">
        <p class="mt-1.5 text-[11px] text-[#6B7C96]">
            Format JPG, PNG, atau WEBP. Maksimal 4 MB.
            @if ($isEdit)
                Kosongkan jika tidak ingin mengganti foto.
            @endif
        </p>
        @error('image')
            <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="title" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Judul Kegiatan</label>
        <input type="text" id="title" name="title" value="{{ old('title', $isEdit ? $item->title : '') }}"
               placeholder="Contoh: Kerja Bakti Rayon" maxlength="120" required
               class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
        @error('title')
            <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="activity_date" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Tanggal Kegiatan</label>
        <input type="date" id="activity_date" name="activity_date"
               value="{{ old('activity_date', $isEdit ? $item->activity_date->format('Y-m-d') : '') }}" required
               class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
        @error('activity_date')
            <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="description" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Deskripsi Kegiatan</label>
        <textarea id="description" name="description" rows="4" maxlength="1000" required
                  placeholder="Ceritakan kegiatan yang terdokumentasi pada foto ini..."
                  class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2.5 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">{{ old('description', $isEdit ? $item->description : '') }}</textarea>
        @error('description')
            <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
        @enderror
    </div>
</div>
