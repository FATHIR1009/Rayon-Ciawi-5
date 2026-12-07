@extends('layouts.dashboard')

@section('title', 'Laporan Piket')
@section('heading', 'Laporan Piket Rayon')
@section('subheading', 'Riwayat laporan piket rayon dari Duta Kebersihan.')

@section('content')
    @php
        $historyRoute = auth()->user()?->isSecretary() ? 'secretary.picket-reports.index' : 'admin.picket-reports.index';
    @endphp

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-2">
            <div class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wide text-[#6B7C96]">Tanggal laporan</p>
                        <p class="mt-1 text-[15px] font-extrabold text-[#1E2B49]">
                            {{ $date ? $date->locale('id')->translatedFormat('l, d F Y') : 'Belum ada laporan' }}
                        </p>
                        @if ($reporterName)
                            <p class="mt-0.5 text-[11px] text-[#6B7C96]">
                                Dilaporkan oleh <span class="font-semibold text-[#1E2B49]">{{ $reporterName }}</span>
                            </p>
                        @endif
                    </div>
                    <div class="flex flex-col items-end gap-2">
                        <div class="flex gap-2">
                            <span class="rounded-full bg-[#10B981]/10 px-3 py-1.5 text-[11px] font-bold text-[#10B981]">{{ $present }} hadir</span>
                            <span class="rounded-full bg-[#6B7C96]/10 px-3 py-1.5 text-[11px] font-bold text-[#6B7C96]">{{ max($total - $present, 0) }} tidak hadir</span>
                        </div>
                        @if ($whatsappText)
                            <button type="button"
                                    data-copy-report
                                    data-copy-source="#picket-whatsapp-text"
                                    class="rounded-lg bg-[#25D366] px-3 py-1.5 text-[10px] font-bold text-white transition hover:bg-[#1ebe5b]">
                                Salin untuk WhatsApp
                            </button>
                        @endif
                    </div>
                </div>
                @if ($whatsappText)
                    <textarea id="picket-whatsapp-text" readonly class="hidden">{{ $whatsappText }}</textarea>
                @endif
            </div>

            @forelse ($records as $scheduleId => $attendanceRows)
                @php
                    $schedule = $attendanceRows->first()?->schedule;
                @endphp

                <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
                    <div class="border-b border-[#E2E8F0] bg-[#F8FAFC] px-5 py-3">
                        <p class="text-[13px] font-bold text-[#1E2B49]">{{ $schedule?->task_type ?? 'Jadwal piket' }}</p>
                        <p class="text-[11px] text-[#6B7C96]">{{ $schedule?->location_detail ?: 'Lingkungan rayon' }}</p>
                    </div>

                    <div class="divide-y divide-[#E2E8F0]">
                        @foreach ($attendanceRows as $attendance)
                            <div class="flex items-center gap-3 px-5 py-3">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#304970]/10 text-[10px] font-extrabold uppercase text-[#304970]">
                                    {{ \Illuminate\Support\Str::substr($attendance->student?->name ?? '?', 0, 2) }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-[13px] font-semibold text-[#1E2B49]">{{ $attendance->student?->name ?? 'Siswa' }}</p>
                                    <p class="text-[10px] text-[#6B7C96]">
                                        {{ $attendance->student?->nis ?? '-' }} &middot; {{ $attendance->student?->class ?? '-' }}
                                    </p>
                                </div>
                                @php
                                    $task = $attendance->schedule?->taskForPosition($attendance->schedule?->students->firstWhere('id', $attendance->student_id)?->pivot?->position, $date);
                                @endphp
                                @if ($task)
                                    <span class="shrink-0 rounded-full bg-[#E8863A]/10 px-2.5 py-1 text-[10px] font-bold text-[#E8863A]">{{ $task }}</span>
                                @endif
                                <span class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-bold {{ $attendance->is_present ? 'bg-[#10B981]/10 text-[#10B981]' : 'bg-[#EF4444]/10 text-[#EF4444]' }}">
                                    {{ $attendance->is_present ? 'Hadir' : 'Tidak hadir' }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="rounded-xl border border-dashed border-[#E2E8F0] bg-white px-6 py-14 text-center">
                    <p class="text-[13px] font-semibold text-[#1E2B49]">Belum ada laporan pada tanggal ini.</p>
                    <p class="mt-1 text-[11px] text-[#6B7C96]">Laporan akan muncul setelah Duta Kebersihan mengisi ceklis piket.</p>
                </div>
            @endforelse
        </div>

        <div class="space-y-4">
            <div class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <h2 class="text-[13px] font-bold text-[#1E2B49]">Daftar Tanggal</h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">Pilih tanggal untuk melihat detail.</p>

                <div class="mt-4 space-y-2">
                    @forelse ($history as $row)
                        @php
                            $rowDate = \App\Support\PicketDay::parse((string) $row->report_date);
                        @endphp

                        <a href="{{ route($historyRoute, ['date' => (string) $row->report_date]) }}"
                           class="flex items-center justify-between gap-3 rounded-lg border px-3 py-2.5 transition {{ $date?->toDateString() === (string) $row->report_date ? 'border-[#E8863A] bg-[#E8863A]/5' : 'border-[#E2E8F0] hover:border-[#E8863A]/50' }}">
                            <div class="min-w-0">
                                <p class="truncate text-[11px] font-semibold text-[#1E2B49]">
                                    {{ $rowDate ? $rowDate->locale('id')->translatedFormat('l, d M Y') : $row->report_date }}
                                </p>
                                <p class="text-[10px] text-[#6B7C96]">{{ (int) $row->present }}/{{ (int) $row->total }} hadir</p>
                            </div>
                            <span class="shrink-0 text-[10px] font-bold text-[#E8863A]">Lihat</span>
                        </a>
                    @empty
                        <p class="rounded-lg border border-dashed border-[#E2E8F0] px-3 py-6 text-center text-[11px] text-[#6B7C96]">
                            Belum ada laporan tersimpan.
                        </p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
