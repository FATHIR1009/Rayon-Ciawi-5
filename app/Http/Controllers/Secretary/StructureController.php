<?php

namespace App\Http\Controllers\Secretary;

use App\Http\Controllers\Controller;
use App\Models\Position;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StructureController extends Controller
{
    /**
     * Display the organization structure and member assignment form.
     */
    public function index(Request $request): View
    {
        $positions = Position::query()
            ->with(['students' => fn ($query) => $query->orderBy('name')])
            ->withCount('students')
            ->orderBy('name')
            ->get();

        $editing = null;

        if ($request->integer('edit') > 0) {
            $editing = $positions->firstWhere('id', $request->integer('edit'));
        }

        if ($editing?->isAdminControlled()) {
            $editing = null;
        }

        return view('secretary.structure.index', [
            'positions' => $positions,
            'editing' => $editing,
            'students' => Student::query()->with('position')->orderBy('name')->get(),
            'assignablePositions' => $positions->reject(fn (Position $position) => $position->isAdminControlled())->values(),
        ]);
    }

    /**
     * Store a new position.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('positions', 'name')],
        ], [
            'name.unique' => 'Nama jabatan sudah ada.',
        ]);

        if (Position::isAdminControlledName($data['name'])) {
            return back()
                ->withInput()
                ->withErrors(['name' => 'Jabatan Bendahara dan Sekretaris hanya dapat diatur oleh admin.']);
        }

        Position::create($data);

        return redirect()
            ->route('secretary.structure.index')
            ->with('status', 'Jabatan berhasil ditambahkan.');
    }

    /**
     * Update an existing position name and sync the roles of its members.
     */
    public function update(Request $request, Position $position): RedirectResponse
    {
        if ($position->isAdminControlled()) {
            return redirect()
                ->route('secretary.structure.index')
                ->with('error', 'Jabatan Bendahara dan Sekretaris hanya dapat diatur oleh admin.');
        }

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('positions', 'name')->ignore($position->id),
            ],
        ], [
            'name.unique' => 'Nama jabatan sudah ada.',
        ]);

        if (Position::isAdminControlledName($data['name'])) {
            return back()
                ->withInput()
                ->withErrors(['name' => 'Jabatan Bendahara dan Sekretaris hanya dapat diatur oleh admin.']);
        }

        DB::transaction(function () use ($position, $data) {
            $position->update($data);

            $role = Position::roleForName($position->name);

            $position->students()
                ->with('user')
                ->get()
                ->each(fn (Student $student) => $student->user?->update(['role' => $role]));
        });

        return redirect()
            ->route('secretary.structure.index')
            ->with('status', 'Jabatan berhasil diperbarui.');
    }

    /**
     * Delete a position that is not used by any student.
     */
    public function destroy(Position $position): RedirectResponse
    {
        if ($position->isAdminControlled()) {
            return redirect()
                ->route('secretary.structure.index')
                ->with('error', 'Jabatan Bendahara dan Sekretaris hanya dapat diatur oleh admin.');
        }

        if ($position->students()->exists()) {
            return redirect()
                ->route('secretary.structure.index')
                ->with('error', 'Jabatan masih dipakai siswa. Pindahkan siswa terlebih dahulu.');
        }

        $position->delete();

        return redirect()
            ->route('secretary.structure.index')
            ->with('status', 'Jabatan berhasil dihapus.');
    }

    /**
     * Assign a student to a position. Bendahara and Sekretaris are locked to the admin.
     */
    public function updateMember(Request $request, Student $student): RedirectResponse
    {
        if ($student->position?->isAdminControlled()) {
            return redirect()
                ->route('secretary.structure.index')
                ->with('error', 'Jabatan Bendahara dan Sekretaris hanya dapat diatur oleh admin.');
        }

        $data = $request->validate([
            'position_id' => ['nullable', 'integer', 'exists:positions,id'],
        ], [
            'position_id.exists' => 'Jabatan yang dipilih tidak valid.',
        ]);

        $position = isset($data['position_id'])
            ? Position::find($data['position_id'])
            : null;

        if ($position?->isAdminControlled()) {
            return redirect()
                ->route('secretary.structure.index')
                ->with('error', 'Jabatan Bendahara dan Sekretaris hanya dapat diatur oleh admin.');
        }

        DB::transaction(function () use ($student, $position) {
            $student->update(['position_id' => $position?->id]);

            $student->user?->update([
                'role' => Position::roleForName($position?->name),
            ]);
        });

        return redirect()
            ->route('secretary.structure.index')
            ->with('status', 'Jabatan '.$student->name.' berhasil diperbarui.');
    }
}
