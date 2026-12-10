<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Position;
use App\Models\Student;
use App\Support\StructureManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Mengelola struktur organisasi rayon, termasuk penetapan bendahara dan sekretaris oleh admin.
 */
class PositionController extends Controller
{
    /**
     * Menampilkan struktur pengurus beserta form kelola jabatan dan anggotanya.
     */
    public function index(Request $request): View
    {
        // Muat posisi beserta anggotanya (eager loading) sekaligus jumlah anggotanya.
        $positions = Position::query()
            ->with(['students' => fn ($query) => $query->orderBy('name')])
            ->withCount('students')
            ->orderBy('name')
            ->get();

        // Cari posisi bendahara dan sekretaris untuk pilihan cepat di form.
        $bendahara = $positions->first(fn (Position $position) => $position->isBendahara());
        $sekretaris = $positions->first(fn (Position $position) => $position->isSekretaris());

        $editing = null;

        // Cari jabatan yang sedang diedit dari daftar umum.
        if ($request->integer('edit') > 0) {
            $editing = $positions->firstWhere('id', $request->integer('edit'));
        }

        // Jabatan yang dikendalikan admin tetap diatur lewat panel khusus.
        if ($editing?->isAdminControlled()) {
            $editing = null;
        }

        return view('admin.positions.index', [
            'positions' => $positions,
            'students' => Student::query()->with('position')->orderBy('name')->get(),
            'bendaharaPosition' => $bendahara,
            'bendaharaIds' => $bendahara?->students->pluck('id')->all() ?? [],
            'sekretarisPosition' => $sekretaris,
            'sekretarisIds' => $sekretaris?->students->pluck('id')->all() ?? [],
            'editing' => $editing,
            'assignablePositions' => $positions->reject(fn (Position $position) => $position->isAdminControlled())->values(),
        ]);
    }

    /**
     * Menyimpan jabatan baru dari halaman admin.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('positions', 'name')],
        ], [
            'name.unique' => 'Nama jabatan sudah ada.',
        ]);

        // Bendahara dan Sekretaris hanya dibuat melalui panel khusus admin.
        if (Position::isAdminControlledName($data['name'])) {
            return back()
                ->withInput()
                ->withErrors(['name' => 'Jabatan Bendahara dan Sekretaris diatur melalui panel khusus admin.']);
        }

        StructureManager::create($data['name']);

        return redirect()
            ->route('admin.positions.index')
            ->with('status', 'Jabatan berhasil ditambahkan.');
    }

    /**
     * Memperbarui nama jabatan dan menyinkronkan role para anggotanya.
     */
    public function update(Request $request, Position $position): RedirectResponse
    {
        // Jabatan khusus admin hanya boleh diubah melalui panelnya.
        if ($position->isAdminControlled()) {
            return redirect()
                ->route('admin.positions.index')
                ->with('error', 'Jabatan Bendahara dan Sekretaris hanya dapat diubah melalui panel khusus admin.');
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
                ->withErrors(['name' => 'Jabatan Bendahara dan Sekretaris diatur melalui panel khusus admin.']);
        }

        StructureManager::rename($position, $data['name']);

        return redirect()
            ->route('admin.positions.index')
            ->with('status', 'Jabatan berhasil diperbarui.');
    }

    /**
     * Menghapus jabatan yang tidak dipakai oleh siswa mana pun.
     */
    public function destroy(Position $position): RedirectResponse
    {
        // Jabatan khusus admin hanya boleh dihapus melalui alur khusus.
        if ($position->isAdminControlled()) {
            return redirect()
                ->route('admin.positions.index')
                ->with('error', 'Jabatan Bendahara dan Sekretaris hanya dapat diatur melalui panel khusus admin.');
        }

        // Tolak penghapusan jabatan yang masih dipakai siswa.
        if (! StructureManager::delete($position)) {
            return redirect()
                ->route('admin.positions.index')
                ->with('error', 'Jabatan masih dipakai siswa. Pindahkan siswa terlebih dahulu.');
        }

        return redirect()
            ->route('admin.positions.index')
            ->with('status', 'Jabatan berhasil dihapus.');
    }

    /**
     * Menetapkan siswa ke suatu jabatan umum dan menyesuaikan role akunnya.
     */
    public function updateMember(Request $request, Student $student): RedirectResponse
    {
        // Anggota pada jabatan khusus admin diatur lewat panel Bendahara/Sekretaris.
        if ($student->position?->isAdminControlled()) {
            return redirect()
                ->route('admin.positions.index')
                ->with('error', 'Jabatan Bendahara dan Sekretaris diatur melalui panel khusus admin.');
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
                ->route('admin.positions.index')
                ->with('error', 'Jabatan Bendahara dan Sekretaris diatur melalui panel khusus admin.');
        }

        StructureManager::assign($student, $position);

        return redirect()
            ->route('admin.positions.index')
            ->with('status', 'Jabatan '.$student->name.' berhasil diperbarui.');
    }

    /**
     * Menetapkan maksimal dua siswa sebagai bendahara (khusus admin).
     */
    public function updateBendahara(Request $request): RedirectResponse
    {
        return $this->assignStudentsToPosition($request, 'bendahara_ids', 'Bendahara', 'bendahara', 'Bendahara');
    }

    /**
     * Menetapkan maksimal dua siswa sebagai sekretaris (khusus admin).
     */
    public function updateSekretaris(Request $request): RedirectResponse
    {
        return $this->assignStudentsToPosition($request, 'sekretaris_ids', 'Sekretaris', 'sekretaris', 'Sekretaris');
    }

    /**
     * Memindahkan siswa terpilih ke posisi yang dikelola admin lalu menyinkronkan role akunnya.
     */
    private function assignStudentsToPosition(
        Request $request,
        string $field,
        string $positionName,
        string $keyword,
        string $label
    ): RedirectResponse {
        // Validasi daftar siswa terpilih dengan batas maksimal dua orang.
        $data = $request->validate([
            $field => ['nullable', 'array', 'max:2'],
            $field.'.*' => ['integer', 'exists:students,id'],
        ], [
            $field.'.max' => $label.' maksimal 2 orang.',
            $field.'.*.exists' => 'Siswa yang dipilih tidak valid.',
        ]);

        // Bersihkan id siswa dari duplikat dan pastikan bertipe integer.
        $selectedIds = collect($data[$field] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        // Jalankan seluruh perubahan posisi dan role dalam satu transaction.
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

            // Kembalikan siswa yang dikeluarkan ke posisi Anggota dan perbarui role-nya.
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

            // Pindahkan siswa terpilih ke posisi ini dan sesuaikan role akun loginnya.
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
