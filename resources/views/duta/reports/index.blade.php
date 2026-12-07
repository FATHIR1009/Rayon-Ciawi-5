@extends('layouts.dashboard')

@section('title', 'Laporan Piket')
@section('heading', 'Laporan Piket Rayon')
@section('subheading', 'Ceklis siswa yang benar-benar melaksanakan piket rayon. Piket WC bukan tanggung jawab Duta Kebersihan.')

@section('content')
    @php
        $today = \App\Support\PicketDay::today();
        $yesterday = $today->subDay();
        $todayName = \App\Support\PicketDay::nameFor($today);
        $yesterdayName = \App\Support\PicketDay::nameFor($yesterday);
    @endphp

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-2">
            <div class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wide text-[#6B7C96]">Tanggal laporan</p>
                        <p class="mt-1 text-[15px] font-extrabold text-[#1E2B49]">
                            {{ $date ? $date->locale('id')->translatedFormat('l, d F Y') : 'Tidak ada hari piket' }}
                        </p>
                        @if ($dayName)
                            <p class="mt-0.5 text-[11px] text-[#6B7C96]">Jadwal piket hari {{ $dayName }}.</p>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @if ($todayName)
                            <a href="{{ route('duta.reports.index', ['date' => $today->toDateString()]) }}"
                               class="rounded-lg px-3.5 py-2 text-[11px] font-bold transition {{ $date?->isSameDay($today) ? 'bg-[#E8863A] text-white' : 'border border-[#E2E8F0] text-[#304970] hover:border-[#E8863A]' }}">
                                Hari ini
                            </a>
                        @endif
                        @if ($yesterdayName)
                            <a href="{{ route('duta.reports.index', ['date' => $yesterday->toDateString()]) }}"
                               class="rounded-lg px-3.5 py-2 text-[11px] font-bold transition {{ $date?->isSameDay($yesterday) ? 'bg-[#E8863A] text-white' : 'border border-[#E2E8F0] text-[#304970] hover:border-[#E8863A]' }}">
                                Kemarin
                            </a>
                        @endif
                    </div>
                </div>

                @if ($date && ! $canEdit)
                    <div class="mt-4 rounded-lg border border-[#F59E0B]/30 bg-[#F59E0B]/10 px-4 py-3">
                        <p class="text-[11px] font-semibold text-[#92400E]">
                            Laporan tanggal ini hanya dapat dilihat. Pengisian hanya untuk hari ini dan kemarin.
                        </p>
                    </div>
                @endif
            </div>

            @if ($date && $canEdit)
                @if ($editing)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border px-4 py-3 {{ $hasReport ? 'border-[#F59E0B]/40 bg-[#F59E0B]/10' : 'border-[#10B981]/30 bg-[#10B981]/5' }}">
                        <div class="flex items-start gap-3">
                            <span class="mt-0.5 shrink-0 rounded-full px-2 py-0.5 text-[9px] font-extrabold uppercase tracking-wide text-white {{ $hasReport ? 'bg-[#F59E0B]' : 'bg-[#10B981]' }}">
                                {{ $hasReport ? 'Mode Edit' : 'Laporan Baru' }}
                            </span>
                            <div>
                                <p class="text-[11px] font-bold text-[#1E2B49]">
                                    {{ $hasReport ? 'Anda sedang mengedit laporan yang sudah tersimpan.' : 'Belum ada laporan untuk tanggal ini.' }}
                                </p>
                                <p class="mt-0.5 text-[10px] text-[#6B7C96]">
                                    {{ $hasReport
                                        ? 'Perubahan yang disimpan akan menimpa laporan sebelumnya.'
                                        : 'Ceklis siswa yang benar-benar melaksanakan piket, lalu simpan laporan.' }}
                                </p>
                            </div>
                        </div>

                        @if ($hasReport)
                            <a href="{{ route('duta.reports.index', ['date' => $date->toDateString(), 'mode' => 'view']) }}"
                               data-cancel-edit
                               class="rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2 text-[11px] font-bold text-[#304970] transition hover:border-[#EF4444] hover:text-[#EF4444]">
                                Batal Edit
                            </a>
                        @endif
                    </div>
                @else
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#304970]/20 bg-[#304970]/5 px-4 py-3">
                        <div class="flex items-start gap-3">
                            <span class="mt-0.5 shrink-0 rounded-full bg-[#304970] px-2 py-0.5 text-[9px] font-extrabold uppercase tracking-wide text-white">
                                Mode Lihat
                            </span>
                            <div>
                                <p class="text-[11px] font-bold text-[#1E2B49]">Laporan tersimpan ditampilkan tanpa bisa diubah.</p>
                                <p class="mt-0.5 text-[10px] text-[#6B7C96]">Pilih Edit Laporan untuk mulai mengubah isi laporan.</p>
                            </div>
                        </div>

                        <a href="{{ route('duta.reports.index', ['date' => $date->toDateString()]) }}"
                           class="rounded-lg bg-[#E8863A] px-3.5 py-2 text-[11px] font-bold text-white transition hover:bg-[#d9772e]">
                            Edit Laporan
                        </a>
                    </div>
                @endif
            @endif

            @if ($schedules->isEmpty())
                <div class="rounded-xl border border-dashed border-[#E2E8F0] bg-white px-6 py-14 text-center">
                    <p class="text-[13px] font-semibold text-[#1E2B49]">Belum ada jadwal piket rayon.</p>
                    <p class="mt-1 text-[11px] text-[#6B7C96]">
                        {{ $dayName ? 'Sekretaris belum menyusun jadwal rayon untuk hari '.$dayName.'.' : 'Pilih tanggal piket terlebih dahulu.' }}
                    </p>
                </div>
            @else
                <form method="POST" action="{{ route('duta.reports.store') }}" data-picket-form>
                    @csrf
                    <input type="hidden" name="report_date" value="{{ $date?->toDateString() }}">

                    <div class="space-y-4">
                        @foreach ($schedules as $schedule)
                            @php
                                $presentCount = $schedule->students->filter(fn ($student) => $attendances->get($schedule->id.'-'.$student->id)?->is_present)->count();
                                $totalCount = $schedule->students->count();
                            @endphp

                            <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
                                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] bg-[#F8FAFC] px-5 py-4">
                                    <div>
                                        <p class="text-[13px] font-bold text-[#1E2B49]">{{ $schedule->task_type }}</p>
                                        <p class="text-[11px] text-[#6B7C96]">{{ $schedule->location_detail ?: 'Lingkungan rayon' }}</p>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <span class="rounded-full bg-[#304970]/10 px-2.5 py-1 text-[10px] font-bold text-[#304970]" data-present-count>
                                            {{ $presentCount }}/{{ $totalCount }} hadir
                                        </span>
                                        @if ($editing && $totalCount > 0)
                                            <label class="flex cursor-pointer items-center gap-1.5 text-[10px] font-bold text-[#6B7C96]">
                                                <input type="checkbox" data-select-all="schedule-{{ $schedule->id }}"
                                                       class="h-3.5 w-3.5 rounded border-[#E2E8F0] text-[#E8863A] focus:ring-[#E8863A]">
                                                Pilih semua
                                            </label>
                                        @endif
                                    </div>
                                </div>

                                <div class="divide-y divide-[#E2E8F0]" id="schedule-{{ $schedule->id }}">
                                    @forelse ($schedule->students as $student)
                                        @php
                                            $attendance = $attendances->get($schedule->id.'-'.$student->id);
                                        @endphp
                                        <label class="flex cursor-pointer items-center gap-3 px-5 py-3 transition hover:bg-[#F8FAFC] {{ $editing ? '' : 'cursor-default' }}">
                                            <input type="checkbox"
                                                   name="attendance[{{ $schedule->id }}][{{ $student->id }}]"
                                                   value="1"
                                                   @checked($attendance?->is_present)
                                                   @disabled(! $editing)
                                                   class="h-5 w-5 rounded border-[#E2E8F0] text-[#E8863A] focus:ring-[#E8863A]">
                                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#304970]/10 text-[10px] font-extrabold uppercase text-[#304970]">
                                                {{ \Illuminate\Support\Str::substr($student->name, 0, 2) }}
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate text-[13px] font-semibold text-[#1E2B49]">{{ $student->name }}</span>
                                                <span class="block text-[10px] text-[#6B7C96]">{{ $student->nis }} &middot; {{ $student->class }}</span>
                                            </span>
                                            @php
                                                $task = $schedule->taskFor($student, $date);
                                            @endphp
                                            @if ($task)
                                                <span class="shrink-0 rounded-full bg-[#E8863A]/10 px-2 py-0.5 text-[9px] font-bold text-[#E8863A]">{{ $task }}</span>
                                            @endif
                                        </label>
                                    @empty
                                        <p class="px-5 py-8 text-center text-[11px] italic text-[#6B7C96]">Belum ada siswa pada jadwal ini.</p>
                                    @endforelse
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if ($editing && $schedules->isNotEmpty())
                        <div class="sticky bottom-4 z-20 mt-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#E2E8F0] bg-white/95 px-5 py-4 shadow-lg backdrop-blur">
                            <div>
                                <p class="text-[11px] font-bold text-[#1E2B49]">{{ $hasReport ? 'Simpan perubahan laporan?' : 'Simpan laporan piket?' }}</p>
                                <p class="text-[10px] text-[#6B7C96]">Ceklis hanya siswa yang benar-benar piket.</p>
                            </div>
                            <button type="submit" class="rounded-lg bg-[#E8863A] px-5 py-2.5 text-[12px] font-bold text-white transition hover:bg-[#d9772e]">
                                {{ $hasReport ? 'Simpan Perubahan' : 'Simpan Laporan' }}
                            </button>
                        </div>
                    @endif
                </form>
            @endif
        </div>

        <div class="space-y-4">
            @if ($hasReport && $whatsappText)
                <div class="rounded-xl border border-[#25D366]/40 bg-[#25D366]/5 p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[12px] font-bold text-[#1E2B49]">Laporan tersimpan</p>
                            <p class="mt-1 text-[11px] leading-relaxed text-[#6B7C96]">
                                Dilaporkan oleh
                                <span class="font-semibold text-[#1E2B49]">{{ $reporterName ?: 'Duta Kebersihan' }}</span>
                            </p>
                        </div>
                        <button type="button"
                                data-copy-report
                                data-copy-source="#picket-whatsapp-text"
                                class="shrink-0 rounded-lg bg-[#25D366] px-3 py-2 text-[10px] font-bold text-white transition hover:bg-[#1ebe5b]">
                            Salin untuk WhatsApp
                        </button>
                    </div>
                    <textarea id="picket-whatsapp-text" readonly class="hidden">{{ $whatsappText }}</textarea>
                </div>
            @endif

            <div class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <h2 class="text-[13px] font-bold text-[#1E2B49]">Riwayat Laporan</h2>
                <p class="mt-0.5 text-[11px] text-[#6B7C96]">Hanya hari ini dan kemarin yang bisa diubah.</p>

                <div class="mt-4 space-y-2">
                    @forelse ($history as $row)
                        @php
                            $rowDate = \App\Support\PicketDay::parse((string) $row->report_date);
                            $rowCanEdit = $rowDate ? \App\Support\PicketDay::canEdit($rowDate) : false;
                            $isActive = $date?->toDateString() === (string) $row->report_date;
                        @endphp

                        <a href="{{ route('duta.reports.index', ['date' => (string) $row->report_date]) }}"
                           class="flex items-center justify-between gap-3 rounded-lg border px-3 py-2.5 transition {{ $isActive ? 'border-[#E8863A] bg-[#E8863A]/5' : 'border-[#E2E8F0] hover:border-[#E8863A]/50' }}">
                            <div class="min-w-0">
                                <p class="truncate text-[11px] font-semibold text-[#1E2B49]">
                                    {{ $rowDate ? $rowDate->locale('id')->translatedFormat('l, d M Y') : $row->report_date }}
                                </p>
                                <p class="text-[10px] text-[#6B7C96]">{{ (int) $row->present }}/{{ (int) $row->total }} hadir</p>
                            </div>
                            @if ($isActive && $editing && $rowCanEdit)
                                <span class="shrink-0 rounded-full bg-[#F59E0B]/15 px-2 py-0.5 text-[9px] font-bold text-[#B45309]">Mode edit</span>
                            @else
                                <span class="shrink-0 rounded-full px-2 py-0.5 text-[9px] font-bold {{ $rowCanEdit ? 'bg-[#10B981]/10 text-[#10B981]' : 'bg-[#6B7C96]/10 text-[#6B7C96]' }}">
                                    {{ $rowCanEdit ? 'Bisa diedit' : 'Arsip' }}
                                </span>
                            @endif
                        </a>
                    @empty
                        <p class="rounded-lg border border-dashed border-[#E2E8F0] px-3 py-6 text-center text-[11px] text-[#6B7C96]">
                            Belum ada laporan tersimpan.
                        </p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-[#0EA5E9]/30 bg-[#0EA5E9]/5 p-5">
                <p class="text-[12px] font-bold text-[#1E2B49]">Tanggung jawab Duta</p>
                <p class="mt-1 text-[11px] leading-relaxed text-[#6B7C96]">
                    Laporan hanya mencakup piket rayon. Piket WC tidak perlu dicatat di sini.
                </p>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-select-all]').forEach((master) => {
            const container = document.getElementById(master.dataset.selectAll);

            if (! container) {
                return;
            }

            const checkboxes = Array.from(container.querySelectorAll('input[type="checkbox"]'));

            const refreshCounter = () => {
                const card = master.closest('.rounded-xl');
                const counter = card?.querySelector('[data-present-count]');

                if (! counter) {
                    return;
                }

                const total = checkboxes.length;
                const present = checkboxes.filter((checkbox) => checkbox.checked).length;

                counter.textContent = `${present}/${total} hadir`;
            };

            master.addEventListener('change', () => {
                checkboxes.forEach((checkbox) => {
                    checkbox.checked = master.checked;
                });

                refreshCounter();
            });

            checkboxes.forEach((checkbox) => {
                checkbox.addEventListener('change', () => {
                    master.checked = checkboxes.every((item) => item.checked);
                    refreshCounter();
                });
            });

            refreshCounter();
        });

        const picketForm = document.querySelector('[data-picket-form]');

        if (picketForm) {
            const attendanceCheckboxes = Array.from(picketForm.querySelectorAll('input[name^="attendance["]'));

            picketForm.addEventListener('submit', async (event) => {
                event.preventDefault();

                const total = attendanceCheckboxes.length;
                const present = attendanceCheckboxes.filter((checkbox) => checkbox.checked).length;

                if (typeof window.confirmAction !== 'function') {
                    picketForm.submit();

                    return;
                }

                const confirmed = await window.confirmAction(
                    present === 0
                        ? {
                            title: 'Tidak ada yang piket?',
                            message: `Tidak ada siswa yang dicentang dari ${total} siswa terjadwal. Yakin tidak ada yang piket sama sekali?`,
                            confirmLabel: 'Ya, Simpan Kosong',
                            tone: 'red',
                        }
                        : {
                            title: 'Simpan laporan piket?',
                            message: `${present} dari ${total} siswa akan ditandai hadir, sisanya tercatat tidak hadir.`,
                            confirmLabel: 'Ya, Simpan',
                            tone: 'orange',
                        },
                );

                if (confirmed) {
                    picketForm.submit();
                }
            });
        }

        document.querySelectorAll('[data-cancel-edit]').forEach((link) => {
            link.addEventListener('click', async (event) => {
                if (typeof window.confirmAction !== 'function') {
                    return;
                }

                event.preventDefault();

                const confirmed = await window.confirmAction({
                    title: 'Batalkan edit laporan?',
                    message: 'Perubahan yang belum disimpan akan hilang dan laporan tersimpan ditampilkan kembali.',
                    confirmLabel: 'Ya, Batalkan Edit',
                    tone: 'red',
                });

                if (confirmed) {
                    window.location.href = link.href;
                }
            });
        });
    </script>
@endpush
