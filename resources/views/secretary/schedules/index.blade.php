@extends('layouts.dashboard')

@section('title', 'Jadwal Piket')
@section('heading', 'Jadwal Piket')
@section('subheading', 'Susun jadwal piket rayon Senin–Jumat. Setiap siswa maksimal sekali seminggu.')

@section('content')
    @php
        $selectedStudents = old('student_ids', $editing ? $editing->students->pluck('id')->all() : []);
        $selectedStudents = array_map('intval', (array) $selectedStudents);
    @endphp

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="xl:col-span-1">
            <div class="rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-sm">
                <h2 class="text-[14px] font-bold text-[#1E2B49]">
                    {{ $editing ? 'Edit Jadwal Rayon' : 'Tambah Jadwal Rayon' }}
                </h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">Isi detail tugas lalu pilih siswa yang bertugas.</p>

                <form method="POST"
                      action="{{ $editing ? route('secretary.schedules.update', $editing) : route('secretary.schedules.store') }}"
                      class="mt-5 space-y-4">
                    @csrf
                    @if ($editing)
                        @method('PUT')
                    @endif

                    <div>
                        <label for="day" class="mb-1.5 block text-[12px] font-bold text-[#1E2B49]">Hari</label>
                        <select id="day" name="day" required
                                class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                            @foreach (\App\Models\Schedule::PICKET_DAYS as $day)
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
                               value="{{ old('task_type', $editing?->task_type ?? 'Piket Rayon') }}"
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
                               placeholder="Opsional, contoh: Ruang XII PPLG 1"
                               class="h-[42px] w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-[13px] text-[#1E2B49] outline-none focus:border-[#E8863A]">
                        @error('location_detail')
                            <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label class="block text-[12px] font-bold text-[#1E2B49]">Siswa Bertugas</label>
                            <span class="text-[10px] text-[#6B7C96]">{{ count($selectedStudents) }} dipilih</span>
                        </div>
                        <div class="max-h-60 space-y-1 overflow-y-auto rounded-lg border border-[#E2E8F0] bg-[#F1F4F8]/50 p-2">
                            @forelse ($students as $student)
                                @php
                                    $assignment = $rayonAssignments->get($student->id);
                                    $assignedElsewhere = $assignment && (! $editing || $assignment['schedule_id'] !== $editing->id);
                                @endphp

                                <label class="flex cursor-pointer items-center gap-2 rounded-md px-2 py-1.5 {{ $assignedElsewhere ? 'cursor-not-allowed opacity-55' : 'hover:bg-white' }}">
                                    <input type="checkbox" name="student_ids[]" value="{{ $student->id }}"
                                           @checked(in_array($student->id, $selectedStudents, true))
                                           @disabled($assignedElsewhere)
                                           class="h-3.5 w-3.5 rounded border-[#E2E8F0] text-[#E8863A] focus:ring-[#E8863A]">
                                    <span class="text-[12px] text-[#1E2B49]">{{ $student->name }}</span>
                                    <span class="ml-auto text-[10px] text-[#6B7C96]">{{ $student->class }}</span>
                                    @if ($assignedElsewhere)
                                        <span class="rounded bg-[#E8863A]/10 px-1.5 py-0.5 text-[9px] font-bold text-[#E8863A]">{{ $assignment['day'] }}</span>
                                    @endif
                                </label>
                            @empty
                                <p class="px-2 py-3 text-center text-[11px] text-[#6B7C96]">Belum ada siswa.</p>
                            @endforelse
                        </div>
                        @error('student_ids')
                            <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                        @enderror
                        @error('student_ids.*')
                            <p class="mt-1.5 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex gap-2 pt-1">
                        <button type="submit" class="flex-1 rounded-lg bg-[#E8863A] px-4 py-2 text-[12px] font-bold text-white transition hover:bg-[#d9772e]">
                            {{ $editing ? 'Simpan Perubahan' : 'Tambah Jadwal' }}
                        </button>
                        @if ($editing)
                            <a href="{{ route('secretary.schedules.index') }}" class="flex items-center rounded-lg border border-[#E2E8F0] px-4 text-[12px] font-semibold text-[#6B7C96] hover:text-[#1E2B49]">Batal</a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="mt-4 rounded-xl border border-[#E8863A]/30 bg-[#E8863A]/5 p-5">
                <p class="text-[12px] font-bold text-[#1E2B49]">Aturan jadwal rayon</p>
                <p class="mt-1 text-[11px] leading-relaxed text-[#6B7C96]">
                    Piket rayon hanya Senin–Jumat. Satu siswa hanya boleh mendapat satu jadwal rayon per minggu.
                </p>
            </div>
        </div>

        <div class="space-y-4 xl:col-span-2">
            @foreach (\App\Models\Schedule::DAYS as $day)
                @if ($schedules->has($day))
                    @php
                        $date = \App\Support\PicketDay::nextDateForDay($day);
                    @endphp

                    <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
                        @include('layouts.partials.schedule-day-header', [
                            'day' => $day,
                            'date' => $date,
                            'count' => $schedules[$day]->count(),
                        ])

                        <div class="divide-y divide-[#E2E8F0]">
                            @foreach ($schedules[$day] as $schedule)
                                <div class="flex flex-wrap items-start justify-between gap-3 px-6 py-4">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-[13px] font-semibold text-[#1E2B49]">{{ $schedule->task_type }}</p>
                                            <span class="rounded-full px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide {{ $schedule->isRayon() ? 'bg-[#E8863A]/10 text-[#E8863A]' : 'bg-[#0EA5E9]/10 text-[#0EA5E9]' }}">
                                                {{ $schedule->isRayon() ? 'Rayon' : 'WC' }}
                                            </span>
                                        </div>
                                        <p class="mt-0.5 text-[11px] text-[#6B7C96]">{{ $schedule->location_detail ?: 'Lingkungan rayon' }}</p>
                                        <div class="mt-2 flex flex-wrap gap-1.5">
                                            @forelse ($schedule->students as $student)
                                                @php
                                                    $task = $schedule->taskFor($student, $date);
                                                @endphp
                                                <span class="rounded-md bg-[#304970]/10 px-2 py-0.5 text-[10px] font-semibold text-[#304970]">{{ $student->name }}</span>
                                                @if ($task)
                                                    <span class="rounded-md bg-[#E8863A]/10 px-2 py-0.5 text-[10px] font-semibold text-[#E8863A]">{{ $task }}</span>
                                                @endif
                                            @empty
                                                <span class="text-[10px] italic text-[#6B7C96]">Belum ada siswa ditugaskan.</span>
                                            @endforelse
                                        </div>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-2">
                                        @if ($schedule->isRayon())
                                            <a href="{{ route('secretary.schedules.index', ['edit' => $schedule->id]) }}"
                                               class="rounded-md border border-[#E2E8F0] px-3 py-1.5 text-[11px] font-semibold text-[#304970] transition hover:border-[#304970]">Edit</a>
                                            <form method="POST" action="{{ route('secretary.schedules.destroy', $schedule) }}"
                                                  data-confirm-form
                                                  data-confirm-title="Hapus jadwal?"
                                                  data-confirm-message="Jadwal {{ $schedule->task_type }} akan dihapus permanen."
                                                  data-confirm-label="Ya, Hapus"
                                                  data-confirm-tone="red">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-md border border-[#EF4444]/30 px-3 py-1.5 text-[11px] font-semibold text-[#EF4444] transition hover:bg-[#EF4444] hover:text-white">Hapus</button>
                                            </form>
                                        @else
                                            <span class="rounded-md border border-[#E2E8F0] px-3 py-1.5 text-[10px] font-semibold text-[#6B7C96]">Menunggu data WC</span>
                                        @endif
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
                    <p class="mt-1 text-[11px] text-[#6B7C96]">Tambahkan jadwal rayon pertama melalui formulir di samping.</p>
                </div>
            @endif
        </div>
    </div>
@endsection
