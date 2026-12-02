@extends('layouts.dashboard')

@section('title', 'Jadwal Piket')
@section('heading', 'Jadwal Piket')
@section('subheading', 'Atur jadwal piket rayon dan pembagian tugas siswa')

@section('content')
    @php
        $selectedStudents = old('student_ids', $editing ? $editing->students->pluck('id')->all() : []);
        $selectedStudents = array_map('intval', (array) $selectedStudents);
    @endphp

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="xl:col-span-1">
            <div class="rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-sm">
                <h2 class="text-[14px] font-bold text-[#1E2B49]">
                    {{ $editing ? 'Edit Jadwal' : 'Tambah Jadwal' }}
                </h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">Isi detail tugas lalu pilih siswa yang bertugas.</p>

                <form method="POST"
                      action="{{ $editing ? route('admin.schedules.update', $editing) : route('admin.schedules.store') }}"
                      class="mt-5 space-y-4">
                    @csrf
                    @if ($editing)
                        @method('PUT')
                    @endif

                    <div>
                        <label for="day" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Hari</label>
                        <select id="day" name="day" required
                                class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                            @foreach (\App\Models\Schedule::DAYS as $day)
                                <option value="{{ $day }}" @selected(old('day', $editing?->day) === $day)>{{ $day }}</option>
                            @endforeach
                        </select>
                        @error('day')
                            <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="task_type" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Jenis Tugas</label>
                        <input type="text" id="task_type" name="task_type" maxlength="50" required
                               value="{{ old('task_type', $editing?->task_type) }}"
                               placeholder="Contoh: Piket Rayon"
                               class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                        @error('task_type')
                            <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="location_detail" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Detail Lokasi</label>
                        <input type="text" id="location_detail" name="location_detail" maxlength="100"
                               value="{{ old('location_detail', $editing?->location_detail) }}"
                               placeholder="Opsional, contoh: Gedung A Lantai 2"
                               class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                        @error('location_detail')
                            <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Siswa Bertugas</label>
                        <div class="max-h-52 space-y-1 overflow-y-auto rounded-lg border border-[#E2E8F0] bg-[#F1F4F8]/50 p-2">
                            @forelse ($students as $student)
                                <label class="flex cursor-pointer items-center gap-2 rounded-md px-2 py-1.5 hover:bg-white">
                                    <input type="checkbox" name="student_ids[]" value="{{ $student->id }}"
                                           @checked(in_array($student->id, $selectedStudents, true))
                                           class="h-3.5 w-3.5 rounded border-[#E2E8F0] text-[#E8863A] focus:ring-[#E8863A]">
                                    <span class="text-[12px] text-[#1E2B49]">{{ $student->name }}</span>
                                    <span class="ml-auto text-[10px] text-[#6B7C96]">{{ $student->class }}</span>
                                </label>
                            @empty
                                <p class="px-2 py-3 text-center text-[11px] text-[#6B7C96]">Belum ada siswa.</p>
                            @endforelse
                        </div>
                        @error('student_ids.*')
                            <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex gap-2 pt-1">
                        <button type="submit" class="flex-1 rounded-lg bg-[#E8863A] px-4 py-2 text-[12px] font-bold text-white transition hover:bg-[#d9772e]">
                            {{ $editing ? 'Simpan Perubahan' : 'Tambah Jadwal' }}
                        </button>
                        @if ($editing)
                            <a href="{{ route('admin.schedules.index') }}" class="flex items-center rounded-lg border border-[#E2E8F0] px-4 text-[12px] font-semibold text-[#6B7C96] hover:text-[#1E2B49]">Batal</a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <div class="space-y-4 xl:col-span-2">
            @foreach (\App\Models\Schedule::DAYS as $day)
                @if ($schedules->has($day))
                    <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
                        <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-3">
                            <h2 class="text-[13px] font-bold text-[#1E2B49]">{{ $day }}</h2>
                            <span class="rounded-md bg-[#E8863A]/10 px-2 py-1 text-[10px] font-bold text-[#E8863A]">
                                {{ $schedules[$day]->count() }} jadwal
                            </span>
                        </div>

                        <div class="divide-y divide-[#E2E8F0]">
                            @foreach ($schedules[$day] as $schedule)
                                <div class="flex flex-wrap items-start justify-between gap-3 px-6 py-4">
                                    <div class="min-w-0">
                                        <p class="text-[13px] font-semibold text-[#1E2B49]">{{ $schedule->task_type }}</p>
                                        <p class="mt-0.5 text-[11px] text-[#6B7C96]">{{ $schedule->location_detail ?: 'Lingkungan rayon' }}</p>
                                        <div class="mt-2 flex flex-wrap gap-1.5">
                                            @forelse ($schedule->students as $student)
                                                <span class="rounded-md bg-[#304970]/10 px-2 py-0.5 text-[10px] font-semibold text-[#304970]">{{ $student->name }}</span>
                                            @empty
                                                <span class="text-[10px] italic text-[#6B7C96]">Belum ada siswa ditugaskan.</span>
                                            @endforelse
                                        </div>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-2">
                                        <a href="{{ route('admin.schedules.index', ['edit' => $schedule->id]) }}"
                                           class="rounded-md border border-[#E2E8F0] px-3 py-1.5 text-[11px] font-semibold text-[#304970] transition hover:border-[#304970]">Edit</a>
                                        <form method="POST" action="{{ route('admin.schedules.destroy', $schedule) }}"
                                              data-confirm-form
                                              data-confirm-title="Hapus jadwal?"
                                              data-confirm-message="Jadwal {{ $schedule->task_type }} akan dihapus permanen."
                                              data-confirm-label="Ya, Hapus"
                                              data-confirm-tone="red">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-md border border-[#EF4444]/30 px-3 py-1.5 text-[11px] font-semibold text-[#EF4444] transition hover:bg-[#EF4444] hover:text-white">Hapus</button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach

            @if ($schedules->isEmpty())
                <div class="rounded-xl border border-dashed border-[#E2E8F0] bg-white px-6 py-14 text-center">
                    <p class="text-[13px] font-semibold text-[#1E2B49]">Belum ada jadwal piket.</p>
                    <p class="mt-1 text-[11px] text-[#6B7C96]">Tambahkan jadwal pertama melalui formulir di samping.</p>
                </div>
            @endif
        </div>
    </div>
@endsection
