<?php

namespace App\Http\Controllers\Secretary;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Models\Student;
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
}
