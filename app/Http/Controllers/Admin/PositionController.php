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
     * Display the organization structure in read-only mode.
     */
    public function index(): View
    {
        $positions = Position::query()
            ->with(['students' => fn ($query) => $query->orderBy('name')])
            ->withCount('students')
            ->orderBy('name')
            ->get();

        $bendahara = $positions->first(fn (Position $position) => $position->isBendahara());

        return view('admin.positions.index', [
            'positions' => $positions,
            'students' => Student::query()->with('position')->orderBy('name')->get(),
            'bendaharaPosition' => $bendahara,
            'bendaharaIds' => $bendahara?->students->pluck('id')->all() ?? [],
        ]);
    }

    /**
     * Assign up to two students as treasurer (admin-only control).
     */
    public function updateBendahara(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'bendahara_ids' => ['nullable', 'array', 'max:2'],
            'bendahara_ids.*' => ['integer', 'exists:students,id'],
        ], [
            'bendahara_ids.max' => 'Bendahara maksimal 2 orang.',
            'bendahara_ids.*.exists' => 'Siswa yang dipilih tidak valid.',
        ]);

        $selectedIds = collect($data['bendahara_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        DB::transaction(function () use ($selectedIds) {
            $bendahara = Position::query()
                ->whereRaw('LOWER(name) LIKE ?', ['%bendahara%'])
                ->first() ?? Position::create(['name' => 'Bendahara']);

            $anggota = Position::query()
                ->whereRaw('LOWER(name) LIKE ?', ['%anggota%'])
                ->first();

            $currentBendaharaIds = Student::query()
                ->where('position_id', $bendahara->id)
                ->pluck('id');

            $removedIds = $currentBendaharaIds->diff($selectedIds);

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
                    ->update(['position_id' => $bendahara->id]);

                Student::query()
                    ->whereIn('id', $selectedIds)
                    ->with('user')
                    ->get()
                    ->each(fn (Student $student) => $student->user?->update([
                        'role' => Position::roleForName($bendahara->name),
                    ]));
            }
        });

        return redirect()
            ->route('admin.positions.index')
            ->with('status', 'Pengaturan Bendahara berhasil disimpan.');
    }
}
