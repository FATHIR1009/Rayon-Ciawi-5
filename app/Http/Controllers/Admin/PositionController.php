<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Position;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PositionController extends Controller
{
    /**
     * Display the organization structure with the admin-managed positions.
     */
    public function index(): View
    {
        $positions = Position::query()
            ->with(['students' => fn ($query) => $query->orderBy('name')])
            ->withCount('students')
            ->orderBy('name')
            ->get();

        $bendahara = $positions->first(fn (Position $position) => $position->isBendahara());
        $sekretaris = $positions->first(fn (Position $position) => $position->isSekretaris());

        return view('admin.positions.index', [
            'positions' => $positions,
            'students' => Student::query()->with('position')->orderBy('name')->get(),
            'bendaharaPosition' => $bendahara,
            'bendaharaIds' => $bendahara?->students->pluck('id')->all() ?? [],
            'sekretarisPosition' => $sekretaris,
            'sekretarisIds' => $sekretaris?->students->pluck('id')->all() ?? [],
        ]);
    }

    /**
     * Assign up to two students as treasurer (admin-only control).
     */
    public function updateBendahara(Request $request): RedirectResponse
    {
        return $this->assignStudentsToPosition($request, 'bendahara_ids', 'Bendahara', 'bendahara', 'Bendahara');
    }

    /**
     * Assign up to two students as secretary (admin-only control).
     */
    public function updateSekretaris(Request $request): RedirectResponse
    {
        return $this->assignStudentsToPosition($request, 'sekretaris_ids', 'Sekretaris', 'sekretaris', 'Sekretaris');
    }

    /**
     * Move the selected students into the given admin-managed position and sync their roles.
     */
    private function assignStudentsToPosition(
        Request $request,
        string $field,
        string $positionName,
        string $keyword,
        string $label
    ): RedirectResponse {
        $data = $request->validate([
            $field => ['nullable', 'array', 'max:2'],
            $field.'.*' => ['integer', 'exists:students,id'],
        ], [
            $field.'.max' => $label.' maksimal 2 orang.',
            $field.'.*.exists' => 'Siswa yang dipilih tidak valid.',
        ]);

        $selectedIds = collect($data[$field] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        DB::transaction(function () use ($selectedIds, $positionName, $keyword) {
            $position = Position::query()
                ->whereRaw('LOWER(name) LIKE ?', ['%'.$keyword.'%'])
                ->first() ?? Position::create(['name' => $positionName]);

            $anggota = Position::query()
                ->whereRaw('LOWER(name) LIKE ?', ['%anggota%'])
                ->first();

            $currentIds = Student::query()
                ->where('position_id', $position->id)
                ->pluck('id');

            $removedIds = $currentIds->diff($selectedIds);

            if ($removedIds->isNotEmpty()) {
                Student::query()
                    ->whereIn('id', $removedIds)
                    ->update(['position_id' => $anggota?->id]);

                Student::query()
                    ->whereIn('id', $removedIds)
                    ->with('user')
                    ->get()
                    ->each(fn (Student $student) => $student->user?->update([
                        'role' => Position::roleForName($anggota?->name),
                    ]));
            }

            if ($selectedIds->isNotEmpty()) {
                Student::query()
                    ->whereIn('id', $selectedIds)
                    ->update(['position_id' => $position->id]);

                Student::query()
                    ->whereIn('id', $selectedIds)
                    ->with('user')
                    ->get()
                    ->each(fn (Student $student) => $student->user?->update([
                        'role' => Position::roleForName($position->name),
                    ]));
            }
        });

        return redirect()
            ->route('admin.positions.index')
            ->with('status', 'Pengaturan '.$label.' berhasil disimpan.');
    }
}
