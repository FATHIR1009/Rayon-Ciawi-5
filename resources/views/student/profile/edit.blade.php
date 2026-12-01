@extends('layouts.dashboard')

@section('title', 'Profil Saya')
@section('heading', 'Profil & Pengaturan')
@section('subheading', 'Perbarui foto dan bio profil Anda')

@section('content')
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-sm xl:col-span-1">
            <div class="flex flex-col items-center text-center">
                @if ($student->avatar)
                    <img src="{{ Storage::disk('public')->url($student->avatar) }}" alt="{{ $student->name }}"
                         class="h-24 w-24 rounded-full object-cover">
                @else
                    <span class="flex h-24 w-24 items-center justify-center rounded-full bg-[#304970] text-3xl font-extrabold text-white">
                        {{ \Illuminate\Support\Str::substr($student->name, 0, 1) }}
                    </span>
                @endif
                <h2 class="mt-4 text-[15px] font-bold text-[#1E2B49]">{{ $student->name }}</h2>
                <p class="text-[11px] text-[#6B7C96]">{{ $student->class }} &middot; NIS {{ $student->nis }}</p>
                <span class="mt-3 rounded-full bg-[#E8863A]/10 px-3 py-1 text-[10px] font-bold text-[#E8863A]">
                    {{ $student->position?->name ?? 'Anggota' }}
                </span>
            </div>
        </div>

        <div class="rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-sm xl:col-span-2">
            <h2 class="text-[14px] font-bold text-[#1E2B49]">Ubah Profil</h2>
            <p class="mt-0.5 text-[11px] text-[#6B7C96]">Data NIS, nama, dan kelas hanya dapat diubah oleh Pembimbing Siswa.</p>

            <form method="POST" action="{{ route('student.profile.update') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="avatar" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Foto Profil</label>
                    <input type="file" id="avatar" name="avatar" accept="image/png,image/jpeg,image/webp"
                           class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-[12px] text-[#1E2B49] file:mr-3 file:rounded-md file:border-0 file:bg-[#304970] file:px-3 file:py-1.5 file:text-[11px] file:font-semibold file:text-white">
                    <p class="mt-1.5 text-[11px] text-[#6B7C96]">JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
                    @error('avatar')
                        <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="bio" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Bio Singkat</label>
                    <textarea id="bio" name="bio" rows="4" maxlength="150"
                              placeholder="Ceritakan singkat tentang Anda (opsional)"
                              class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2.5 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">{{ old('bio', $student->bio) }}</textarea>
                    @error('bio')
                        <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                    @enderror
                </div>

                <div class="border-t border-[#E2E8F0] pt-5">
                    <h3 class="text-[13px] font-bold text-[#1E2B49]">Ubah Password</h3>
                    <p class="mt-0.5 text-[11px] text-[#6B7C96]">Kosongkan kolom di bawah jika tidak ingin mengganti password.</p>

                    <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label for="current_password" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Password Lama</label>
                            <input type="password" id="current_password" name="current_password" autocomplete="current-password"
                                   class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                            @error('current_password')
                                <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Password Baru</label>
                            <input type="password" id="password" name="password" autocomplete="new-password"
                                   class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                            <p class="mt-1.5 text-[11px] text-[#6B7C96]">Minimal 8 karakter.</p>
                            @error('password')
                                <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Konfirmasi Password Baru</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password"
                                   class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                        </div>
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit" class="rounded-lg bg-[#E8863A] px-5 py-2 text-[12px] font-bold text-white transition hover:bg-[#d9772e]">
                        Simpan Profil
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
