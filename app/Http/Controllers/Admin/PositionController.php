<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Position;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Mengelola struktur organisasi rayon, termasuk penetapan bendahara dan sekretaris oleh admin.
 */
class PositionController extends Controller
{
    /**
     * Menampilkan struktur pengurus beserta daftar posisi dan anggotanya.
     */
    public function index(): View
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
