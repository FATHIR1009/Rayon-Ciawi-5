@extends('layouts.dashboard')

@section('title', 'Jadwal Piket')
@section('heading', 'Jadwal Piket')
@section('subheading', 'Susun jadwal piket rayon Senin–Jumat. Setiap siswa maksimal sekali seminggu.')

@section('content')
    @php
        $selectedStudents = old('student_ids', $editing ? $editing->students->pluck('id')->all() : []);
        $selectedStudents = array_map('intval', (array) $selectedStudents);
        $preview = session('rayon_preview');
        $weekStart = \App\Support\PicketDay::today();
    @endphp

    @if (session('randomize_error'))
        <div class="mb-4 rounded-lg border border-[#EF4444]/20 bg-[#EF4444]/5 px-4 py-3 text-[12px] font-semibold text-[#EF4444]">
            {{ session('randomize_error') }}
        </div>
    @endif

    @if (session('status'))
        <div class="mb-4 rounded-lg border border-[#22C55E]/20 bg-[#22C55E]/5 px-4 py-3 text-[12px] font-semibold text-[#166534]">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-4">
        <div class="xl:col-span-1">
            <div class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <h2 class="text-[14px] font-bold text-[#1E2B49]">Acak Jadwal Rayon</h2>
                <p class="mt-1 text-[11px] leading-relaxed text-[#6B7C96]">
                    Acak semua siswa kelas X dan XI. Hasil dapat diubah sebelum disimpan.
                </p>

                <form method="POST" action="{{ route('secretary.schedules.randomize') }}" class="mt-5"
                      data-confirm-form
                      data-confirm-title="Acak jadwal siswa?"
                      data-confirm-message="Pembagian siswa ke Senin–Jumat akan diacak ulang. Jadwal lama tetap aman sampai hasil baru disimpan."
                      data-confirm-label="Ya, Acak Siswa"
                      data-confirm-tone="orange">
                    @csrf
                    <button type="submit" class="w-full rounded-lg bg-[#E8863A] px-4 py-2.5 text-[12px] font-bold text-white transition hover:bg-[#d9772e]">
                        Acak Jadwal Minggu Ini
                    </button>
                </form>

                @if ($preview)
                    <form id="randomize-save-form" method="POST" action="{{ route('secretary.schedules.randomize.save') }}" class="mt-3">
                        @csrf
                        <button type="submit" class="w-full rounded-lg border border-[#22C55E]/30 bg-[#22C55E]/10 px-4 py-2.5 text-[12px] font-bold text-[#166534] transition hover:bg-[#22C55E] hover:text-white">
                            Simpan Jadwal
                        </button>
                    </form>
                @endif

                @error('assignments')
                    <p class="mt-2 text-[11px] font-semibold text-[#EF4444]">{{ $message }}</p>
                @enderror

                <div class="mt-5 rounded-lg border border-[#E8863A]/20 bg-[#E8863A]/5 p-3">
                    <p class="text-[11px] font-bold text-[#1E2B49]">Aturan jadwal</p>
                    <ul class="mt-2 space-y-1 text-[10px] leading-relaxed text-[#6B7C96]">
                        <li>• Selasa: siswa kelas XI</li>
                        <li>• Kamis: siswa kelas X</li>
                        <li>• Hari lain: campuran X dan XI</li>
                        <li>• Siswa kelas XII tidak termasuk</li>
                        <li>• Maksimal 7 siswa per jadwal</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="space-y-4 xl:col-span-3">
            <div class="overflow-hidden rounded-xl border border-[#E8863A]/30 bg-white shadow-sm">
                <div class="border-b border-[#E2E8F0] px-5 py-4">
                    <p class="text-[13px] font-bold text-[#1E2B49]">Rotasi Tugas Piket 4 Minggu</p>
                    <p class="mt-0.5 text-[11px] text-[#6B7C96]">Tabel ini dipakai bersama untuk semua jadwal piket rayon.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-[620px] w-full border-collapse text-center">
                        <thead>
                            <tr class="bg-[#304970] text-[11px] text-white">
                                <th class="border-r border-white/30 px-3 py-2.5 text-left">Posisi</th>
                                @foreach (range(1, 4) as $week)
                                    <th class="border-r border-white/30 px-3 py-2.5 last:border-r-0">Minggu {{ $week }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach (range(1, 7) as $position)
                                <tr class="border-t border-[#E2E8F0] text-[11px] text-[#1E2B49]">
                                    <th class="border-r border-[#E2E8F0] px-3 py-2 text-left font-semibold">Orang ke-{{ $position }}</th>
                                    @foreach (range(1, 4) as $week)
                                        <td class="border-r border-[#E2E8F0] px-3 py-2 last:border-r-0">
                                            {{ $rotationMatrix[$position][$week - 1] ?? '-' }}
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($preview)
                <div class="overflow-hidden rounded-xl border border-[#E8863A]/30 bg-white shadow-sm">
                    <div class="border-b border-[#E2E8F0] px-5 py-4">
                        <p class="text-[13px] font-bold text-[#1E2B49]">Hasil Acak Jadwal</p>
                        <p class="mt-0.5 text-[11px] text-[#6B7C96]">Periksa siswa dan tugas, lalu simpan.</p>
                    </div>

                    @foreach (\App\Models\Schedule::PICKET_DAYS as $day)
                        <div class="border-b border-[#E2E8F0] px-5 py-4 last:border-b-0">
                            <div class="mb-3 flex items-center justify-between gap-3">
                                <p class="text-[12px] font-bold text-[#1E2B49]">{{ $day }}</p>
                                <span class="text-[10px] text-[#6B7C96]">{{ count($preview[$day] ?? []) }} siswa</span>
                            </div>

                            @if (! empty($preview[$day]))
                                <div class="grid gap-2 sm:grid-cols-2">
                                    @foreach ($preview[$day] as $student)
                                        <div class="flex items-center gap-2 rounded-lg border border-[#E2E8F0] px-3 py-2">
                                            <div class="min-w-0 flex-1">
                                                <p class="truncate text-[11px] font-semibold text-[#1E2B49]">{{ $student['name'] }}</p>
                                                <p class="text-[9px] text-[#6B7C96]">{{ $student['class'] }}</p>
                                            </div>
                                            <select name="assignments[{{ $day }}][{{ $student['id'] }}]"
                                                    form="randomize-save-form"
                                                    class="h-8 rounded-md border border-[#E2E8F0] px-2 text-[10px] font-semibold text-[#E8863A] outline-none">
                                                @foreach (range(1, 7) as $position)
                                                    <option value="{{ $position }}" @selected($student['position'] === $position)>
                                                        {{ \App\Support\PicketWeek::taskForWeek($position, \App\Support\PicketWeek::currentWeek()) }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-[10px] italic text-[#6B7C96]">Belum ada siswa di hari ini.</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    @if ($schedules->isEmpty())
        <div class="mt-6 rounded-xl border border-dashed border-[#E2E8F0] bg-white px-6 py-14 text-center">
            <p class="text-[13px] font-semibold text-[#1E2B49]">Belum ada jadwal piket.</p>
            <p class="mt-1 text-[11px] text-[#6B7C96]">Gunakan tombol acak untuk membuat jadwal rayon minggu ini.</p>
        </div>
    @else
        <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
            @foreach ([
                'RAYON' => ['title' => 'Piket Rayon'],
                'BATHROOM' => ['title' => 'Piket WC'],
            ] as $type => $section)
                @php
                    $sectionSchedules = $schedules->flatten()
                        ->filter(fn ($schedule) => $schedule->type === $type
                            && ! \App\Support\PicketDay::isPassedInFocusWeek($schedule->day))
                        ->values();
                @endphp

                <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-[#E2E8F0] px-5 py-4">
                        <p class="text-[13px] font-bold text-[#1E2B49]">{{ $section['title'] }}</p>
                        <span class="rounded-full px-2 py-1 text-[10px] font-bold {{ $type === 'RAYON' ? 'bg-[#E8863A]/10 text-[#E8863A]' : 'bg-[#0EA5E9]/10 text-[#0EA5E9]' }}">
                            {{ $sectionSchedules->count() }} jadwal
                        </span>
                    </div>

                    @if ($sectionSchedules->isEmpty())
                        <div class="px-5 py-8 text-center">
                            <p class="text-[11px] text-[#6B7C96]">
                                {{ $type === 'RAYON' ? 'Belum ada jadwal piket rayon.' : 'Belum ada jadwal piket WC.' }}
                            </p>
                        </div>
                    @else
                        <div class="space-y-3 p-4">
                            @foreach (\App\Models\Schedule::PICKET_DAYS as $day)
                                @php
                                    $daySchedules = $sectionSchedules->where('day', $day)->values();
                                    $date = \App\Support\PicketDay::dateForDay($day);
                                @endphp

                                @if ($daySchedules->isNotEmpty())
                                    <section class="overflow-hidden rounded-lg border border-[#E2E8F0] bg-white">
                                        @include('layouts.partials.schedule-day-header', [
                                            'day' => $day,
                                            'date' => $date,
                                            'count' => $daySchedules->count(),
                                        ])

                                        @foreach ($daySchedules as $schedule)
                                            @if ($type === 'RAYON')
                                                <div class="p-4">
                                                    <p class="mb-3 text-[11px] font-semibold text-[#6B7C96]">{{ $schedule->location_detail ?: 'Lingkungan rayon' }}</p>
                                                    <div class="overflow-x-auto">
                                                        <table class="w-full border-collapse text-left text-[11px]">
                                                            <thead>
                                                                <tr class="bg-[#F1F4F8] text-[#304970]">
                                                                    <th class="border-b border-[#E2E8F0] px-3 py-2 font-bold">Nama</th>
                                                                    <th class="border-b border-[#E2E8F0] px-3 py-2 font-bold">Tugas</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @forelse ($schedule->students as $student)
                                                                    <tr class="border-b border-[#E2E8F0] last:border-b-0">
                                                                        <td class="px-3 py-2 font-medium text-[#1E2B49]">{{ $student->name }}</td>
                                                                        <td class="px-3 py-2 font-semibold text-[#E8863A]">{{ $schedule->taskFor($student, $date) ?: '-' }}</td>
                                                                    </tr>
                                                                @empty
                                                                    <tr>
                                                                        <td colspan="2" class="px-3 py-4 text-center italic text-[#6B7C96]">Belum ada siswa ditugaskan.</td>
                                                                    </tr>
                                                                @endforelse
                                                            </tbody>
                                                        </table>
                                                    </div>

                                                    <form method="POST" action="{{ route('secretary.schedules.destroy', $schedule) }}"
                                                          class="mt-3"
                                                          data-confirm-form
                                                          data-confirm-title="Hapus jadwal?"
                                                          data-confirm-message="Jadwal {{ $schedule->task_type }} akan dihapus permanen."
                                                          data-confirm-label="Ya, Hapus"
                                                          data-confirm-tone="red">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="rounded-md border border-[#EF4444]/30 px-3 py-1.5 text-[11px] font-semibold text-[#EF4444] transition hover:bg-[#EF4444] hover:text-white">Hapus jadwal</button>
                                                    </form>
                                                </div>
                                            @else
                                                <div class="border-t border-[#E2E8F0] p-4 first:border-t-0">
                                                    <h3 class="text-[12px] font-bold text-[#1E2B49]">{{ $schedule->location_detail ?: 'Lokasi WC belum dicantumkan' }}</h3>
                                                    <p class="mt-2 text-[10px] font-semibold text-[#6B7C96]">Petugas</p>
                                                    @if ($schedule->students->isNotEmpty())
                                                        <ul class="mt-1 grid grid-cols-1 gap-1 sm:grid-cols-2">
                                                            @foreach ($schedule->students as $student)
                                                                <li class="rounded-md bg-[#F1F4F8] px-2.5 py-1.5 text-[10px] font-medium text-[#304970]">{{ $student->name }}</li>
                                                            @endforeach
                                                        </ul>
                                                    @else
                                                        <p class="mt-1 text-[10px] italic text-[#6B7C96]">Belum ada siswa ditugaskan.</p>
                                                    @endif
                                                    <p class="mt-3 text-[9px] font-semibold text-[#6B7C96]">Data dari Kesiswaan</p>
                                                </div>
                                            @endif
                                        @endforeach
                                    </section>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </section>
            @endforeach
        </div>
    @endif
@endsection
