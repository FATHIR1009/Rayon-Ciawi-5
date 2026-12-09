<?php

namespace App\Http\Controllers\Secretary;

use App\Http\Controllers\Controller;
use App\Models\RayonRotation;
use App\Models\Schedule;
use App\Models\Student;
use App\Support\PicketDay;
use App\Support\PicketWeek;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Mengelola jadwal piket rayon, pengacakan jadwal, dan rotasi tugas piket.
 */
class ScheduleController extends Controller
{
    /**
     * Menampilkan jadwal rayon per hari beserta form tambah/ubah jadwal.
     */
    public function index(Request $request): View
    {
        $editing = null;

        // Muat jadwal rayon yang sedang diedit bila parameter edit dikirim.
        if ($request->integer('edit') > 0) {
            $editing = Schedule::query()
                ->rayon()
                ->with('students')
                ->find($request->integer('edit'));
        }

        // Urutkan jadwal sesuai urutan hari, lalu kelompokkan per hari.
        $schedules = Schedule::query()
            ->with('students')
            ->get()
            ->sortBy(fn (Schedule $schedule) => array_search($schedule->day, Schedule::DAYS, true))
            ->groupBy('day');

        $students = Student::query()
            ->with('position')
            ->orderBy('name')
            ->get();

        // Petakan siswa ke jadwal rayonnya agar form dapat menandai pilihan yang sudah ada.
        $rayonAssignments = Schedule::query()
            ->rayon()
            ->with('students:id,name')
            ->get()
            ->flatMap(fn (Schedule $schedule) => $schedule->students->map(fn (Student $student) => [
                'student_id' => $student->id,
                'day' => $schedule->day,
                'schedule_id' => $schedule->id,
            ]))
            ->keyBy('student_id');

        return view('secretary.schedules.index', [
            'schedules' => $schedules,
            'editing' => $editing,
            'students' => $students,
            'rayonAssignments' => $rayonAssignments,
            'rotationMatrix' => PicketWeek::activeMatrix(),
        ]);
    }

    /**
     * Menyimpan jadwal rayon baru beserta siswa yang ditugaskan.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateSchedule($request);

        $schedule = Schedule::create([
            'type' => Schedule::TYPE_RAYON,
            'day' => $data['day'],
            'task_type' => $data['task_type'],
            'location_detail' => $data['location_detail'] ?? null,
        ]);

        $this->syncStudents($schedule, $data['student_ids'] ?? []);

        return redirect()
            ->route('secretary.schedules.index')
            ->with('status', 'Jadwal piket rayon berhasil ditambahkan.');
    }

    /**
     * Memperbarui jadwal rayon yang ada beserta siswa yang ditugaskan.
     */
    public function update(Request $request, Schedule $schedule): RedirectResponse
    {
        // Jadwal piket WC tidak boleh diubah dari halaman ini.
        abort_unless($schedule->isRayon(), 403, 'Jadwal piket WC belum dapat diubah dari halaman ini.');

        $data = $this->validateSchedule($request, $schedule);

        $schedule->update([
            'day' => $data['day'],
            'task_type' => $data['task_type'],
            'location_detail' => $data['location_detail'] ?? null,
        ]);

        $this->syncStudents($schedule, $data['student_ids'] ?? []);

        return redirect()
            ->route('secretary.schedules.index')
            ->with('status', 'Jadwal piket rayon berhasil diperbarui.');
    }

    /**
     * Menghapus jadwal rayon.
     */
    public function destroy(Schedule $schedule): RedirectResponse
    {
        // Jadwal piket WC tidak boleh dihapus dari halaman ini.
        abort_unless($schedule->isRayon(), 403, 'Jadwal piket WC belum dapat dihapus dari halaman ini.');

        $schedule->delete();

        return redirect()
            ->route('secretary.schedules.index')
            ->with('status', 'Jadwal piket rayon berhasil dihapus.');
    }

    /**
     * Menyinkronkan siswa jadwal sambil mempertahankan posisi rotasi yang sudah ada.
     *
     * @param  array<int, int|string>  $studentIds
     */
    private function syncStudents(Schedule $schedule, array $studentIds): void
    {
        // Ambil posisi rotasi yang sudah dimiliki siswa agar tidak berubah saat disinkronkan.
        $existingPositions = $schedule->students()
            ->pluck('schedule_students.position', 'students.id')
            ->all();

        $usedPositions = [];
        $nextPosition = 1;
        $pivot = [];

        // Pertahankan posisi lama; siswa baru mendapat posisi berikutnya yang belum terpakai.
        foreach (array_values($studentIds) as $studentId) {
            $studentId = (int) $studentId;
            $position = $existingPositions[$studentId] ?? null;

            if ($position === null) {
                while (in_array($nextPosition, $usedPositions, true)) {
                    $nextPosition++;
                }

                $position = $nextPosition;
            }

            $position = (int) $position;
            $usedPositions[] = $position;
            $pivot[$studentId] = [
                'position' => $position,
                // Penanda unik agar satu siswa hanya boleh punya satu jadwal rayon.
                'rayon_student_id' => $studentId,
            ];
        }

        // Sinkronkan tabel pivot schedule_students dengan posisi terbaru.
        $schedule->students()->sync($pivot);
    }

    /**
     * Memvalidasi data jadwal rayon yang dikirim.
     *
     * @return array<string, mixed>
     */
    private function validateSchedule(Request $request, ?Schedule $schedule = null): array
    {
        $data = $request->validate([
            'day' => ['required', 'string', Rule::in(Schedule::PICKET_DAYS)],
            'task_type' => ['required', 'string', 'max:50'],
            'location_detail' => ['nullable', 'string', 'max:100'],
            'student_ids' => ['nullable', 'array', 'max:7'],
            'student_ids.*' => ['integer', 'exists:students,id'],
        ], [
            'day.in' => 'Hari piket hanya Senin sampai Jumat.',
            'task_type.required' => 'Jenis tugas wajib diisi.',
            'student_ids.max' => 'Maksimal 7 siswa per jadwal piket rayon.',
            'student_ids.*.exists' => 'Siswa yang dipilih tidak valid.',
        ]);

        $studentIds = collect($data['student_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        // Pastikan siswa belum terdaftar pada jadwal rayon lain.
        if ($studentIds->isNotEmpty()) {
            $conflicts = Student::query()
                ->whereIn('id', $studentIds)
                ->whereHas('schedules', function ($query) use ($schedule) {
                    $query->where('type', Schedule::TYPE_RAYON);

                    if ($schedule) {
                        $query->whereKeyNot($schedule->id);
                    }
                })
                ->pluck('name');

            if ($conflicts->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'student_ids' => 'Siswa berikut sudah punya jadwal rayon: '.$conflicts->join(', ').'. Satu siswa hanya boleh piket rayon sekali seminggu.',
                ]);
            }
        }

        return $data;
    }

    /**
     * Mengacak pembagian siswa ke jadwal rayon dan menampilkan pratinjaunya.
     */
    public function randomize(Request $request): RedirectResponse
    {
        // Ambil siswa kelas X dan XI yang memenuhi syarat jadwal rayon, lalu acak urutannya.
        $students = Student::query()->get()
            ->filter(fn (Student $student) => $this->rayonClass($student) !== null)
            ->shuffle()
            ->values();

        // Pisahkan siswa kelas XI dan X untuk penempatan pada hari khusus.
        $xi = $students->filter(fn (Student $student) => $this->rayonClass($student) === 'XI')->values();
        $x = $students->filter(fn (Student $student) => $this->rayonClass($student) === 'X')->values();

        if ($xi->isEmpty() || $x->isEmpty()) {
            return back()->with('randomize_error', 'Data siswa kelas X atau XI belum lengkap untuk membuat jadwal.');
        }

        // Lima hari piket hanya menampung maksimal 7 siswa per hari.
        $capacity = count(Schedule::PICKET_DAYS) * 7;

        if ($students->count() > $capacity) {
            return back()->with('randomize_error', "Jumlah siswa melebihi kapasitas {$capacity} siswa (maksimal 7 per hari).");
        }

        $preview = [
            'Senin' => [],
            'Selasa' => [],
            'Rabu' => [],
            'Kamis' => [],
            'Jumat' => [],
        ];

        // Bagi jumlah siswa merata ke lima hari piket, sisanya dibagikan ke hari awal.
        $base = intdiv($students->count(), 5);
        $extra = $students->count() % 5;
        $quotas = [];

        foreach (Schedule::PICKET_DAYS as $index => $day) {
            $quotas[$day] = $base + ($index < $extra ? 1 : 0);
        }

        $xi = $xi->shuffle()->values();
        $x = $x->shuffle()->values();

        if ($xi->count() < $quotas['Selasa'] || $x->count() < $quotas['Kamis']) {
            return back()->with('randomize_error', 'Jumlah siswa kelas X atau XI tidak cukup untuk membagi jadwal dengan seimbang.');
        }

        $tuesdayStudents = $xi->splice(0, $quotas['Selasa']);
        $thursdayStudents = $x->splice(0, $quotas['Kamis']);

        foreach ($tuesdayStudents as $student) {
            $preview['Selasa'][] = $this->previewStudent($student);
        }

        foreach ($thursdayStudents as $student) {
            $preview['Kamis'][] = $this->previewStudent($student);
        }

        $usedIds = collect($preview['Selasa'])->merge($preview['Kamis'])
            ->pluck('id')
            ->all();

        $remaining = $students
            ->filter(fn (Student $student) => ! in_array($student->id, $usedIds, true))
            ->shuffle()
            ->values();

        foreach (['Senin', 'Rabu', 'Jumat'] as $day) {
            $selected = $remaining->splice(0, $quotas[$day]);

            foreach ($selected as $student) {
                $preview[$day][] = $this->previewStudent($student);
            }
        }

        // Acak posisi tugas 1-7 untuk setiap siswa pada pratinjau.
        $positions = collect(range(1, 7))->shuffle()->values()->all();
        foreach ($preview as $day => $assigned) {
            foreach ($assigned as $index => $student) {
                $preview[$day][$index]['position'] = $positions[$index % 7];
            }
        }

        // Simpan pratinjau ke session agar bisa diperiksa sebelum disimpan.
        $request->session()->flash('rayon_preview', $preview);

        return redirect()->route('secretary.schedules.index')
            ->with('status', 'Jadwal berhasil diacak. Periksa hasilnya, lalu ubah atau simpan.');
    }

    /**
     * Menyimpan susunan jadwal rayon hasil pengacakan.
     */
    public function randomizeStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'assignments' => ['required', 'array'],
            'assignments.*' => ['array'],
        ], [
            'assignments.required' => 'Belum ada jadwal yang bisa disimpan.',
            'assignments.*.array' => 'Format jadwal tidak valid.',
        ]);

        $studentIds = [];

        foreach (Schedule::PICKET_DAYS as $day) {
            foreach ($data['assignments'][$day] ?? [] as $studentId => $position) {
                $studentIds[] = (int) $studentId;
            }
        }

        // Pastikan satu siswa hanya dipilih pada satu hari.
        if (count($studentIds) !== count(array_unique($studentIds))) {
            throw ValidationException::withMessages([
                'assignments' => 'Satu siswa tidak boleh dipilih lebih dari satu hari.',
            ]);
        }

        // Validasi setiap penugasan: jumlah per hari, keberadaan siswa, kesesuaian kelas, dan posisi.
        foreach (Schedule::PICKET_DAYS as $day) {
            $dayAssignments = $data['assignments'][$day] ?? [];

            if (count($dayAssignments) > 7) {
                throw ValidationException::withMessages([
                    'assignments' => "Jadwal {$day} maksimal 7 siswa.",
                ]);
            }

            foreach ($dayAssignments as $studentId => $position) {
                $student = Student::query()->find($studentId);

                if (! $student) {
                    throw ValidationException::withMessages([
                        'assignments' => 'Ada siswa yang tidak ditemukan.',
                    ]);
                }

                $class = $this->rayonClass($student);

                if ($class === null) {
                    throw ValidationException::withMessages([
                        'assignments' => 'Siswa kelas XII dan siswa tanpa kelas X/XI tidak boleh masuk jadwal rayon.',
                    ]);
                }

                if ($day === 'Selasa' && $class !== 'XI') {
                    throw ValidationException::withMessages([
                        'assignments' => 'Jadwal Selasa hanya boleh berisi siswa kelas XI.',
                    ]);
                }

                if ($day === 'Kamis' && $class !== 'X') {
                    throw ValidationException::withMessages([
                        'assignments' => 'Jadwal Kamis hanya boleh berisi siswa kelas X.',
                    ]);
                }

                $position = (int) $position;

                if ($position < 1 || $position > 7) {
                    throw ValidationException::withMessages([
                        'assignments' => 'Posisi tugas rayon tidak valid.',
                    ]);
                }
            }
        }

        // Hapus jadwal rayon lama sebelum menyimpan susunan baru.
        Schedule::query()->rayon()->get()->each(fn (Schedule $schedule) => $schedule->delete());

        // Buat ulang jadwal rayon per hari beserta pivot siswa dan posisinya.
        foreach (Schedule::PICKET_DAYS as $day) {
            $assigned = $data['assignments'][$day] ?? [];

            if (count($assigned) === 0) {
                continue;
            }

            $schedule = Schedule::create([
                'type' => Schedule::TYPE_RAYON,
                'day' => $day,
                'task_type' => 'Piket Rayon',
                'location_detail' => null,
            ]);

            $pivot = [];
            foreach ($assigned as $studentId => $position) {
                $studentId = (int) $studentId;
                $position = (int) $position;

                if ($position < 1 || $position > 7) {
                    throw ValidationException::withMessages([
                        'assignments' => 'Posisi tugas rayon tidak valid.',
                    ]);
                }

                $pivot[$studentId] = [
                    'position' => $position,
                    // Penanda unik agar satu siswa hanya boleh punya satu jadwal rayon.
                    'rayon_student_id' => $studentId,
                ];
            }

            $schedule->students()->sync($pivot);
        }

        // Bersihkan pratinjau dari session setelah jadwal disimpan.
        $request->session()->forget('rayon_preview');

        return redirect()->route('secretary.schedules.index')
            ->with('status', 'Jadwal piket rayon berhasil diperbarui.');
    }

    /**
     * Mengacak urutan tugas rotasi rayon dan menyimpannya untuk minggu ini.
     */
    public function randomizeTasks(): RedirectResponse
    {
        $tasks = ['Pel', 'Nyapu', 'Kaca Luar', 'Kaca Dalam'];
        $matrix = [];

        // Acak urutan tugas untuk setiap posisi rotasi.
        foreach (range(1, 7) as $position) {
            $matrix[$position] = collect($tasks)->shuffle()->values()->all();
        }

        // Simpan matriks rotasi baru yang berlaku mulai awal minggu ini.
        RayonRotation::query()->create([
            'starts_at' => PicketDay::today()->startOfWeek(),
            'matrix' => $matrix,
        ]);

        return redirect()->route('secretary.schedules.index')
            ->with('status', 'Urutan tugas rotasi berhasil diacak dan mulai berlaku minggu ini.');
    }

    /**
     * Menentukan tingkat kelas (X atau XI) dari string kelas siswa.
     */
    private function rayonClass(Student $student): ?string
    {
        $class = mb_strtoupper(trim($student->class));

        // Cocokkan awalan kelas agar "XI" tidak terbaca sebagai kelas "X".
        if (preg_match('/^XI(?:\\s|$)/', $class) === 1) {
            return 'XI';
        }

        if (preg_match('/^X(?:\\s|$)/', $class) === 1) {
            return 'X';
        }

        return null;
    }

    /**
     * Menyusun data ringkas siswa untuk pratinjau jadwal.
     *
     * @return array{id: int, name: string, class: string, position: int}
     */
    private function previewStudent(Student $student): array
    {
        return [
            'id' => $student->id,
            'name' => $student->name,
            'class' => $student->class,
            'position' => 0,
        ];
    }
}
