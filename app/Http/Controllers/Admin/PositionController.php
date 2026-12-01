<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Position;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PositionController extends Controller
{
    /**
     * Display positions and the inline create/edit form.
     */
    public function index(Request $request): View
    {
        $editing = null;

        if ($request->integer('edit') > 0) {
            $editing = Position::find($request->integer('edit'));
        }

        return view('admin.positions.index', [
            'positions' => Position::withCount('students')->orderBy('name')->get(),
            'editing' => $editing,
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

        Position::create($data);

        return redirect()
            ->route('admin.positions.index')
            ->with('status', 'Jabatan berhasil ditambahkan.');
    }

    /**
     * Update an existing position.
     */
    public function update(Request $request, Position $position): RedirectResponse
    {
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

        $position->update($data);

        return redirect()
            ->route('admin.positions.index')
            ->with('status', 'Jabatan berhasil diperbarui.');
    }

    /**
     * Delete a position that is not used by any student.
     */
    public function destroy(Position $position): RedirectResponse
    {
        if ($position->students()->exists()) {
            return redirect()
                ->route('admin.positions.index')
                ->with('error', 'Jabatan masih dipakai siswa. Pindahkan siswa terlebih dahulu.');
        }

        $position->delete();

        return redirect()
            ->route('admin.positions.index')
            ->with('status', 'Jabatan berhasil dihapus.');
    }
}
