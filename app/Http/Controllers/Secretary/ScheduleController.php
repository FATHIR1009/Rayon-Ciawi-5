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

class ScheduleController extends Controller
{
    /**
     * Display rayon schedules grouped by day, plus the inline create/edit form.
     */
    public function index(Request $request): View
    {
        $editing = null;

        if ($request->integer('edit') > 0) {
            $editing = Schedule::query()
                ->rayon()
                ->with('students')
                ->find($request->integer('edit'));
        }

        $schedules = Schedule::query()
            ->with('students')
            ->get()
            ->sortBy(fn (Schedule $schedule) => array_search($schedule->day, Schedule::DAYS, true))
            ->groupBy('day');

        $students = Student::query()
            ->with('position')
            ->orderBy('name')
            ->get();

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
     * Store a new rayon schedule and attach the assigned students.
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
     * Update an existing rayon schedule and its assigned students.
     */
    public function update(Request $request, Schedule $schedule): RedirectResponse
    {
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
     * Delete a rayon schedule.
     */
    public function destroy(Schedule $schedule): RedirectResponse
    {
        abort_unless($schedule->isRayon(), 403, 'Jadwal piket WC belum dapat dihapus dari halaman ini.');

        $schedule->delete();

        return redirect()
            ->route('secretary.schedules.index')
            ->with('status', 'Jadwal piket rayon berhasil dihapus.');
    }

    /**
     * Sync students while keeping their existing rotation positions.
     *
     * @param  array<int, int|string>  $studentIds
     */
    private function syncStudents(Schedule $schedule, array $studentIds): void
    {
        $existingPositions = $schedule->students()
            ->pluck('schedule_students.position', 'students.id')
            ->all();

        $usedPositions = [];
        $nextPosition = 1;
        $pivot = [];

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
            $pivot[$studentId] = ['position' => $position];
        }

        $schedule->students()->sync($pivot);
    }

    /**
     * Validate the rayon schedule payload.
     *
     * @return array<string, mixed>
     */
    private function validateSchedule(Request $request, ?Schedule $schedule = null): array
    {
        $data = $request->validate([
            'day' => ['required', 'string', Rule::in(Schedule::PICKET_DAYS)],
            'task_type' => ['required', 'string', 'max:50'],
            'location_detail' => ['nullable', 'string', 'max:100'],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer', 'exists:students,id'],
        ], [
            'day.in' => 'Hari piket hanya Senin sampai Jumat.',
            'task_type.required' => 'Jenis tugas wajib diisi.',
            'student_ids.*.exists' => 'Siswa yang dipilih tidak valid.',
        ]);

        $studentIds = collect($data['student_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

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

    public function randomize(Request $request): RedirectResponse
    {
        $students = Student::query()->get()
            ->filter(fn (Student $student) => $this->rayonClass($student) !== null)
            ->shuffle()
            ->values();

        $xi = $students->filter(fn (Student $student) => $this->rayonClass($student) === 'XI')->values();
        $x = $students->filter(fn (Student $student) => $this->rayonClass($student) === 'X')->values();

        if ($xi->isEmpty() || $x->isEmpty()) {
            return back()->with('randomize_error', 'Data siswa kelas X atau XI belum lengkap untuk membuat jadwal.');
        }

        $preview = [
            'Senin' => [],
            'Selasa' => [],
            'Rabu' => [],
            'Kamis' => [],
            'Jumat' => [],
        ];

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

        $positions = collect(range(1, 7))->shuffle()->values()->all();
        foreach ($preview as $day => $assigned) {
            foreach ($assigned as $index => $student) {
                $preview[$day][$index]['position'] = $positions[$index % 7];
            }
        }

        $request->session()->flash('rayon_preview', $preview);

        return redirect()->route('secretary.schedules.index')
            ->with('status', 'Jadwal berhasil diacak. Periksa hasilnya, lalu ubah atau simpan.');
    }

    public function randomizeStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'assignments' => ['required', 'array'],
        ], [
            'assignments.required' => 'Belum ada jadwal yang bisa disimpan.',
        ]);

        $studentIds = [];

        foreach (Schedule::PICKET_DAYS as $day) {
            foreach ($data['assignments'][$day] ?? [] as $studentId => $position) {
                $studentIds[] = (int) $studentId;
            }
        }

        if (count($studentIds) !== count(array_unique($studentIds))) {
            throw ValidationException::withMessages([
                'assignments' => 'Satu siswa tidak boleh dipilih lebih dari satu hari.',
            ]);
        }

        foreach (Schedule::PICKET_DAYS as $day) {
            foreach ($data['assignments'][$day] ?? [] as $studentId => $position) {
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

        Schedule::query()->rayon()->get()->each(fn (Schedule $schedule) => $schedule->delete());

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

                $pivot[$studentId] = ['position' => $position];
            }

            $schedule->students()->sync($pivot);
        }

        $request->session()->forget('rayon_preview');

        return redirect()->route('secretary.schedules.index')
            ->with('status', 'Jadwal piket rayon berhasil diperbarui.');
    }

    public function randomizeTasks(): RedirectResponse
    {
        $tasks = ['Pel', 'Nyapu', 'Kaca Luar', 'Kaca Dalam'];
        $matrix = [];

        foreach (range(1, 7) as $position) {
            $matrix[$position] = collect($tasks)->shuffle()->values()->all();
        }

        RayonRotation::query()->create([
            'starts_at' => PicketDay::today()->startOfWeek(),
            'matrix' => $matrix,
        ]);

        return redirect()->route('secretary.schedules.index')
            ->with('status', 'Urutan tugas rotasi berhasil diacak dan mulai berlaku minggu ini.');
    }

    private function rayonClass(Student $student): ?string
    {
        $class = mb_strtoupper(trim($student->class));

        if (preg_match('/^XI(?:\\s|$)/', $class) === 1) {
            return 'XI';
        }

        if (preg_match('/^X(?:\\s|$)/', $class) === 1) {
            return 'X';
        }

        return null;
    }

    /**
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
