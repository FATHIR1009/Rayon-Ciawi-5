<?php

namespace App\Http\Controllers\Secretary;

use App\Http\Controllers\Controller;
use App\Models\Position;
use App\Models\Student;
use App\Support\StructureManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Mengelola struktur organisasi, yaitu daftar jabatan dan penugasan anggotanya.
 */
class StructureController extends Controller
{
    /**
     * Menampilkan struktur organisasi beserta form penugasan anggota.
     */
    public function index(Request $request): View
    {
        $positions = Position::query()
            ->with(['students' => fn ($query) => $query->orderBy('name')])
            ->withCount('students')
            ->orderBy('name')
            ->get();

        $editing = null;

        // Cari jabatan yang sedang diedit berdasarkan parameter query.
        if ($request->integer('edit') > 0) {
            $editing = $positions->firstWhere('id', $request->integer('edit'));
        }

        // Jabatan yang dikendalikan admin tidak boleh diedit dari halaman ini.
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
     * Menyimpan jabatan baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('positions', 'name')],
        ], [
            'name.unique' => 'Nama jabatan sudah ada.',
        ]);

        // Tolak pembuatan jabatan yang hanya boleh diatur admin.
        if (Position::isAdminControlledName($data['name'])) {
            return back()
                ->withInput()
                ->withErrors(['name' => 'Jabatan Bendahara dan Sekretaris hanya dapat diatur oleh admin.']);
        }

        StructureManager::create($data['name']);

        return redirect()
            ->route('secretary.structure.index')
            ->with('status', 'Jabatan berhasil ditambahkan.');
    }

    /**
     * Memperbarui nama jabatan dan menyinkronkan role para anggotanya.
     */
    public function update(Request $request, Position $position): RedirectResponse
    {
        // Jabatan yang dikendalikan admin tidak boleh diubah dari halaman ini.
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

        StructureManager::rename($position, $data['name']);

        return redirect()
            ->route('secretary.structure.index')
            ->with('status', 'Jabatan berhasil diperbarui.');
    }

    /**
     * Menghapus jabatan yang tidak dipakai oleh siswa mana pun.
     */
    public function destroy(Position $position): RedirectResponse
    {
        // Jabatan yang dikendalikan admin tidak boleh dihapus dari halaman ini.
        if ($position->isAdminControlled()) {
            return redirect()
                ->route('secretary.structure.index')
                ->with('error', 'Jabatan Bendahara dan Sekretaris hanya dapat diatur oleh admin.');
        }

        // Tolak penghapusan jabatan yang masih dipakai siswa.
        if (! StructureManager::delete($position)) {
            return redirect()
                ->route('secretary.structure.index')
                ->with('error', 'Jabatan masih dipakai siswa. Pindahkan siswa terlebih dahulu.');
        }

        return redirect()
            ->route('secretary.structure.index')
            ->with('status', 'Jabatan berhasil dihapus.');
    }

    /**
     * Menetapkan siswa ke suatu jabatan. Jabatan Bendahara dan Sekretaris hanya dapat diatur admin.
     */
    public function updateMember(Request $request, Student $student): RedirectResponse
    {
        // Jabatan siswa saat ini yang dikendalikan admin tidak boleh diubah dari halaman ini.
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

        // Pastikan jabatan tujuan juga bukan jabatan khusus admin.
        if ($position?->isAdminControlled()) {
            return redirect()
                ->route('secretary.structure.index')
                ->with('error', 'Jabatan Bendahara dan Sekretaris hanya dapat diatur oleh admin.');
        }

        StructureManager::assign($student, $position);

        return redirect()
            ->route('secretary.structure.index')
            ->with('status', 'Jabatan '.$student->name.' berhasil diperbarui.');
    }
}
