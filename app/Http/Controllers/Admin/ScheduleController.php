<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    /**
     * Display schedules grouped by day, plus the inline create/edit form.
     */
    public function index(Request $request): View
    {
        $editing = null;

        if ($request->integer('edit') > 0) {
            $editing = Schedule::with('students')->find($request->integer('edit'));
        }

        $schedules = Schedule::with('students')
            ->get()
            ->sortBy(fn (Schedule $schedule) => array_search($schedule->day, Schedule::DAYS, true))
            ->groupBy('day');

        return view('admin.schedules.index', [
            'schedules' => $schedules,
            'editing' => $editing,
            'students' => Student::orderBy('name')->get(),
        ]);
    }

    /**
     * Store a new schedule and attach the assigned students.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateSchedule($request);

        $schedule = Schedule::create([
            'day' => $data['day'],
            'task_type' => $data['task_type'],
            'location_detail' => $data['location_detail'] ?? null,
        ]);

        $schedule->students()->sync($data['student_ids'] ?? []);

        return redirect()
            ->route('admin.schedules.index')
            ->with('status', 'Jadwal piket berhasil ditambahkan.');
    }

    /**
     * Update an existing schedule and its assigned students.
     */
    public function update(Request $request, Schedule $schedule): RedirectResponse
    {
        $data = $this->validateSchedule($request);

        $schedule->update([
            'day' => $data['day'],
            'task_type' => $data['task_type'],
            'location_detail' => $data['location_detail'] ?? null,
        ]);

        $schedule->students()->sync($data['student_ids'] ?? []);

        return redirect()
            ->route('admin.schedules.index')
            ->with('status', 'Jadwal piket berhasil diperbarui.');
    }

    /**
     * Delete a schedule. Pivot rows are removed by the cascade constraint.
     */
    public function destroy(Schedule $schedule): RedirectResponse
    {
        $schedule->delete();

        return redirect()
            ->route('admin.schedules.index')
            ->with('status', 'Jadwal piket berhasil dihapus.');
    }

    /**
     * Validate the schedule payload.
     *
     * @return array<string, mixed>
     */
    private function validateSchedule(Request $request): array
    {
        return $request->validate([
            'day' => ['required', 'string', Rule::in(Schedule::DAYS)],
            'task_type' => ['required', 'string', 'max:50'],
            'location_detail' => ['nullable', 'string', 'max:100'],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer', 'exists:students,id'],
        ], [
            'day.in' => 'Hari yang dipilih tidak valid.',
            'task_type.required' => 'Jenis tugas wajib diisi.',
            'student_ids.*.exists' => 'Siswa yang dipilih tidak valid.',
        ]);
    }
}
