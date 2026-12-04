@php
    $isEdit = isset($student);
@endphp

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div>
        <label for="nis" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">NIS</label>
        <input type="text" id="nis" name="nis" value="{{ old('nis', $isEdit ? $student->nis : '') }}"
               placeholder="Contoh: 12209001" maxlength="20" inputmode="numeric"
               @if ($isEdit) disabled @else required @endif
               class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-[#F1F4F8] px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A] disabled:cursor-not-allowed disabled:text-[#6B7C96]">
        @if ($isEdit)
            <p class="mt-1.5 text-[11px] text-[#6B7C96]">NIS dan username login tidak dapat diubah.</p>
        @endif
        @error('nis')
            <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="name" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Nama Lengkap</label>
        <input type="text" id="name" name="name" value="{{ old('name', $isEdit ? $student->name : '') }}"
               placeholder="Nama siswa" maxlength="100" required
               class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
        @error('name')
            <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="class" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Kelas</label>
        <input type="text" id="class" name="class" value="{{ old('class', $isEdit ? $student->class : '') }}"
               placeholder="Contoh: XII PPLG 1" maxlength="50" required
               class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
        @error('class')
            <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Jabatan</label>
        <div class="flex h-[42px] items-center rounded-lg border border-[#E2E8F0] bg-[#F1F4F8] px-3 text-[13px] text-[#6B7C96]">
            {{ $isEdit ? ($student->position?->name ?? 'Anggota') : 'Ditentukan oleh Sekretaris' }}
        </div>
        <p class="mt-1.5 text-[11px] text-[#6B7C96]">Jabatan anggota dikelola oleh Sekretaris.</p>
    </div>

    <div class="sm:col-span-2">
        <label for="bio" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Bio Singkat</label>
        <textarea id="bio" name="bio" rows="3" maxlength="150"
                  placeholder="Deskripsi singkat (opsional)"
                  class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2.5 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">{{ old('bio', $isEdit ? $student->bio : '') }}</textarea>
        @error('bio')
            <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
        @enderror
    </div>
</div>

@unless ($isEdit)
    <div class="mt-4 rounded-lg border border-[#E8863A]/30 bg-[#E8863A]/5 px-4 py-3">
        <p class="text-[11px] font-semibold text-[#304970]">
            Akun login dibuat otomatis dengan username <strong>NIS</strong>. Siswa cukup memasukkan NIS pada halaman login.
        </p>
    </div>
@endunless
