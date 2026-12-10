<?php

namespace App\Support;

use App\Models\Position;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

/**
 * Logika bersama pengelolaan struktur organisasi untuk admin dan sekretaris.
 */
final class StructureManager
{
    /**
     * Membuat jabatan baru.
     */
    public static function create(string $name): Position
    {
        return Position::create(['name' => $name]);
    }

    /**
     * Memperbarui nama jabatan dan menyinkronkan role seluruh anggotanya.
     */
    public static function rename(Position $position, string $name): void
    {
        DB::transaction(function () use ($position, $name) {
            $position->update(['name' => $name]);

            $role = Position::roleForName($position->name);

            $position->students()
                ->with('user')
                ->get()
                ->each(fn (Student $student) => $student->user?->update(['role' => $role]));
        });
    }

    /**
     * Menghapus jabatan bila tidak dipakai siswa.
     */
    public static function delete(Position $position): bool
    {
        // Cegah penghapusan jabatan yang masih dipakai siswa.
        if ($position->students()->exists()) {
            return false;
        }

        $position->delete();

        return true;
    }

    /**
     * Memindahkan siswa ke jabatan lain dan menyesuaikan role akunnya.
     */
    public static function assign(Student $student, ?Position $position): void
    {
        DB::transaction(function () use ($student, $position) {
            $student->update(['position_id' => $position?->id]);

            $student->user?->update([
                'role' => Position::roleForName($position?->name),
            ]);
        });
    }
}
