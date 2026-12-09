<?php

namespace App\Console\Commands;

use App\Models\CashPayment;
use App\Models\InfaqPayment;
use App\Models\PicketAttendance;
use App\Models\Position;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;
use Throwable;

/**
 * Command artisan untuk mengimpor siswa, jabatan, dan jadwal piket rayon/WC dari file Excel.
 */
#[Signature('picket:import
    {--wc= : Path file Excel piket WC}
    {--rayon= : Path file Excel piket rayon}
    {--fresh : Hapus data dummy siswa, jadwal, absensi, keuangan, dan jabatan sebelum import}
    {--force : Lewati konfirmasi saat memakai --fresh}')]
#[Description('Import siswa, jabatan, dan jadwal piket rayon/WC dari file Excel.')]
class ImportPicketData extends Command
{
    /**
     * Menjalankan proses import data piket.
     */
    public function handle(): int
    {
        $wcPath = $this->option('wc') ?: database_path('data/piket_wc.xlsx');
        $rayonPath = $this->option('rayon') ?: database_path('data/piket_rayon.xlsx');
        $structurePath = database_path('data/struktur-organisasi.php');

        // Pastikan semua file sumber tersedia sebelum proses import dimulai.
        foreach ([$wcPath, $rayonPath, $structurePath] as $path) {
            if (! is_file($path)) {
                $this->error("File tidak ditemukan: {$path}");

                return self::FAILURE;
            }
        }

        // Minta konfirmasi sebelum menghapus data lama bila opsi --force tidak diberikan.
        if ($this->option('fresh') && ! $this->option('force')) {
            $confirmed = $this->confirm(
                'Semua siswa non-admin, akun, jadwal, absensi, keuangan, dan jabatan akan dihapus. Lanjutkan?'
            );

            if (! $confirmed) {
                $this->warn('Import dibatalkan.');

                return self::FAILURE;
            }
        }

        try {
            $wcRows = $this->readWcRows($wcPath);
            $rayonDays = $this->readRayonDays($rayonPath);
            // Muat definisi struktur organisasi dari file konfigurasi PHP.
            $structure = require $structurePath;

            if (! is_array($structure) || $structure === []) {
                throw new RuntimeException('Data struktur organisasi tidak valid.');
            }

            // Jalankan seluruh proses import dalam satu transaksi agar bisa dibatalkan sekaligus jika gagal.
            $summary = DB::transaction(function () use ($wcRows, $rayonDays, $structure): array {
                if ($this->option('fresh')) {
                    $this->wipeExistingData();
                }

                // Bersihkan jadwal lama supaya hasil import tidak menumpuk.
                Schedule::query()->delete();

                $positions = $this->importPositions($structure);
                $students = $this->importStudents($wcRows);

                $this->assignStructure($students, $structure, $positions);

                $bathroomCount = $this->importBathroomSchedules($wcRows, $students);
                $rayonCount = $this->importRayonSchedules($rayonDays, $students);

                return [
                    'students' => count($students),
                    'positions' => count($positions),
                    'bathroom' => $bathroomCount,
                    'rayon' => $rayonCount,
                ];
            });

            $this->newLine();
            $this->info('Import piket selesai.');
            $this->table(['Data', 'Jumlah'], [
                ['Siswa', $summary['students']],
                ['Jabatan', $summary['positions']],
                ['Jadwal WC', $summary['bathroom']],
                ['Jadwal rayon', $summary['rayon']],
            ]);

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }

    /**
     * Menghapus data dummy sebelumnya dari database.
     */
    private function wipeExistingData(): void
    {
        // Hapus data turunan lebih dulu, lalu siswa, akun non-admin, dan jabatan.
        PicketAttendance::query()->delete();
        CashPayment::query()->delete();
        InfaqPayment::query()->delete();
        Schedule::query()->delete();
        Student::withTrashed()->forceDelete();
        User::query()->where('role', '!=', User::ROLE_ADMIN)->delete();
        Position::query()->delete();
    }

    /**
     * Membuat atau memakai kembali jabatan dari struktur organisasi.
     *
     * @param  array<string, array<int, string>>  $structure
     * @return array<string, Position>
     */
    private function importPositions(array $structure): array
    {
        $positions = [];

        foreach (array_keys($structure) as $name) {
            $positions[$name] = Position::query()->firstOrCreate(['name' => $name]);
        }

        return $positions;
    }

    /**
     * Membuat atau memperbarui siswa beserta akun login-nya.
     *
     * @param  array<int, array{nis: string, name: string, class: string, room: string, day: string, group: string}>  $wcRows
     * @return array<string, Student>
     */
    private function importStudents(array $wcRows): array
    {
        $unique = [];

        foreach ($wcRows as $row) {
            $nis = $row['nis'];

            // Tolak data jika satu NIS muncul dengan nama yang berbeda.
            if (isset($unique[$nis]) && $unique[$nis]['name'] !== $row['name']) {
                throw new RuntimeException("NIS {$nis} muncul dengan nama berbeda di file WC.");
            }

            $unique[$nis] = $row;
        }

        $students = [];

        foreach ($unique as $nis => $row) {
            $user = User::query()->firstOrCreate(
                ['username' => $nis],
                [
                    'password' => User::initialPasswordFor($nis),
                    'role' => User::ROLE_STUDENT,
                ],
            );

            $student = Student::withTrashed()->where('nis', $nis)->first();

            if ($student) {
                // Pulihkan siswa yang sebelumnya dihapus agar datanya bisa dipakai kembali.
                if ($student->trashed()) {
                    $student->restore();
                }

                $student->update([
                    'user_id' => $user->id,
                    'name' => $row['name'],
                    'class' => $row['class'],
                ]);
            } else {
                $student = Student::query()->create([
                    'user_id' => $user->id,
                    'position_id' => null,
                    'nis' => $nis,
                    'name' => $row['name'],
                    'class' => $row['class'],
                    'avatar' => null,
                    'bio' => null,
                ]);
            }

            $students[$nis] = $student;
        }

        return $students;
    }

    /**
     * Menetapkan jabatan dan role setiap siswa sesuai struktur organisasi.
     *
     * @param  array<string, Student>  $students
     * @param  array<string, array<int, string>>  $structure
     * @param  array<string, Position>  $positions
     */
    private function assignStructure(array $students, array $structure, array $positions): void
    {
        $candidates = $this->buildCandidates(array_values($students));
        $assigned = [];

        foreach ($structure as $positionName => $names) {
            $position = $positions[$positionName];

            foreach ($names as $name) {
                $student = $this->resolveStudent($name, $candidates, "struktur {$positionName}");

                // Pastikan satu siswa tidak tercantum di lebih dari satu jabatan.
                if (isset($assigned[$student->id])) {
                    throw new RuntimeException("Siswa {$student->name} tercantum lebih dari sekali di struktur organisasi.");
                }

                $assigned[$student->id] = true;

                $student->update(['position_id' => $position->id]);
                $student->user?->update(['role' => Position::roleForName($positionName)]);
            }
        }
    }

    /**
     * Membuat satu jadwal piket WC untuk setiap hari dan ruangan.
     *
     * @param  array<int, array{nis: string, name: string, class: string, room: string, day: string, group: string}>  $wcRows
     * @param  array<string, Student>  $students
     */
    private function importBathroomSchedules(array $wcRows, array $students): int
    {
        $groups = [];

        // Kelompokkan siswa berdasarkan kombinasi hari dan ruangan WC.
        foreach ($wcRows as $row) {
            $key = $row['day'].'|'.$row['room'];

            $groups[$key] ??= [
                'day' => $row['day'],
                'room' => $row['room'],
                'student_ids' => [],
            ];

            $student = $students[$row['nis']] ?? null;

            if (! $student) {
                throw new RuntimeException("Siswa dengan NIS {$row['nis']} tidak ditemukan.");
            }

            $groups[$key]['student_ids'][$student->id] = $student->id;
        }

        foreach ($groups as $group) {
            $schedule = Schedule::query()->create([
                'type' => Schedule::TYPE_BATHROOM,
                'day' => $group['day'],
                'task_type' => 'Piket WC',
                'location_detail' => $group['room'],
            ]);

            $schedule->students()->sync(array_values($group['student_ids']));
        }

        return count($groups);
    }

    /**
     * Membuat satu jadwal rayon per hari beserta urutan posisi siswa.
     *
     * @param  array<string, array<int, string>>  $rayonDays
     * @param  array<string, Student>  $students
     */
    private function importRayonSchedules(array $rayonDays, array $students): int
    {
        $candidates = $this->buildCandidates(array_values($students));
        $usedStudentIds = [];
        $count = 0;

        foreach ($rayonDays as $day => $names) {
            $schedule = Schedule::query()->create([
                'type' => Schedule::TYPE_RAYON,
                'day' => $day,
                'task_type' => 'Piket Rayon',
                'location_detail' => 'Ruang Rayon',
            ]);

            $pivot = [];

            foreach ($names as $index => $name) {
                $student = $this->resolveStudent($name, $candidates, "jadwal rayon {$day}");

                // Satu siswa tidak boleh mendapat jadwal rayon lebih dari sekali.
                if (isset($usedStudentIds[$student->id])) {
                    throw new RuntimeException("Siswa {$student->name} mendapat lebih dari satu jadwal rayon.");
                }

                $usedStudentIds[$student->id] = true;
                $pivot[$student->id] = [
                    'position' => $index + 1,
                    // Penanda unik agar aturan sekali seminggu untuk rayon ikut terkunci di database.
                    'rayon_student_id' => $student->id,
                ];
            }

            $schedule->students()->sync($pivot);
            $count++;
        }

        return $count;
    }

    /**
     * Membaca baris siswa dari workbook piket WC.
     *
     * @return array<int, array{nis: string, name: string, class: string, room: string, day: string, group: string}>
     */
    private function readWcRows(string $path): array
    {
        $rows = IOFactory::load($path)->getActiveSheet()->toArray(null, true, true, false);
        // Baca baris pertama sebagai header lalu petakan nama kolom ke indeksnya.
        $header = array_map(fn ($cell) => trim((string) $cell), $rows[0] ?? []);
        $columns = array_flip($header);

        // Pastikan semua kolom yang dibutuhkan tersedia di file.
        foreach (['NIS', 'Nama', 'Rombel', 'Nama WC', 'Hari', 'Tugas'] as $column) {
            if (! isset($columns[$column])) {
                throw new RuntimeException("Kolom '{$column}' tidak ditemukan di file piket WC.");
            }
        }

        $data = [];

        foreach (array_slice($rows, 1) as $row) {
            $cells = array_map(fn ($cell) => trim((string) $cell), $row);
            $nis = $cells[$columns['NIS']] ?? '';

            if ($nis === '') {
                continue;
            }

            $day = $cells[$columns['Hari']] ?? '';

            // Hari harus termasuk salah satu hari piket yang dikenal aplikasi.
            if (! in_array($day, Schedule::PICKET_DAYS, true)) {
                throw new RuntimeException("Hari '{$day}' untuk NIS {$nis} tidak valid.");
            }

            $data[] = [
                'nis' => $nis,
                'name' => $cells[$columns['Nama']] ?? '',
                'class' => $cells[$columns['Rombel']] ?? '',
                'room' => $cells[$columns['Nama WC']] ?? '',
                'day' => $day,
                'group' => $cells[$columns['Tugas']] ?? '',
            ];
        }

        if ($data === []) {
            throw new RuntimeException('Tidak ada baris siswa di file piket WC.');
        }

        return $data;
    }

    /**
     * Membaca pembagian petugas harian dari workbook piket rayon.
     *
     * @return array<string, array<int, string>>
     */
    private function readRayonDays(string $path): array
    {
        $rows = IOFactory::load($path)->getActiveSheet()->toArray(null, true, true, false);
        $headerRow = null;
        $dayColumns = [];

        // Cari baris header yang memuat kolom "No." lalu petakan setiap hari ke kolomnya.
        foreach ($rows as $index => $row) {
            $cells = array_map(fn ($cell) => trim((string) $cell), $row);

            if (($cells[1] ?? '') !== 'No.') {
                continue;
            }

            foreach (Schedule::PICKET_DAYS as $day) {
                $column = array_search($day, $cells, true);

                if ($column === false) {
                    throw new RuntimeException("Kolom hari '{$day}' tidak ditemukan di file piket rayon.");
                }

                $dayColumns[$day] = $column;
            }

            $headerRow = $index;
            break;
        }

        if ($headerRow === null) {
            throw new RuntimeException('Header jadwal rayon tidak ditemukan.');
        }

        $days = [];

        foreach (array_slice($rows, $headerRow + 1) as $row) {
            $cells = array_map(fn ($cell) => trim((string) $cell), $row);

            // Hentikan pembacaan saat mencapai baris rekap "total".
            if (Str::startsWith(Str::lower($cells[1] ?? ''), 'total')) {
                break;
            }

            if (($cells[1] ?? '') === '') {
                continue;
            }

            foreach ($dayColumns as $day => $column) {
                $name = $cells[$column] ?? '';

                if ($name === '' || $name === '-') {
                    continue;
                }

                $days[$day][] = $name;
            }
        }

        if ($days === []) {
            throw new RuntimeException('Tidak ada nama petugas di file piket rayon.');
        }

        return $days;
    }

    /**
     * Membentuk daftar nama yang sudah dinormalkan untuk pencocokan siswa.
     *
     * @param  array<int, Student>  $students
     * @return array<int, array{student: Student, norm: string}>
     */
    private function buildCandidates(array $students): array
    {
        return array_map(fn (Student $student) => [
            'student' => $student,
            'norm' => $this->normalizeName($student->name),
        ], $students);
    }

    /**
     * Mencocokkan nama dari workbook ke tepat satu siswa.
     *
     * @param  array<int, array{student: Student, norm: string}>  $candidates
     */
    private function resolveStudent(string $name, array $candidates, string $context): Student
    {
        $normalized = $this->normalizeName($name);

        if ($normalized === '') {
            throw new RuntimeException("Nama kosong pada {$context}.");
        }

        // Coba pencocokan persis terlebih dahulu.
        $exact = array_values(array_filter(
            $candidates,
            fn (array $candidate) => $candidate['norm'] === $normalized,
        ));

        if (count($exact) === 1) {
            return $exact[0]['student'];
        }

        // Jika pencocokan persis gagal, coba berdasarkan awalan nama.
        $prefix = array_values(array_filter(
            $candidates,
            fn (array $candidate) => str_starts_with($candidate['norm'], $normalized)
                || str_starts_with($normalized, $candidate['norm']),
        ));

        if (count($prefix) === 1) {
            return $prefix[0]['student'];
        }

        // Sebagai upaya terakhir, cocokkan berdasarkan seluruh token nama.
        $tokens = explode(' ', $normalized);

        $tokenMatches = array_values(array_filter(
            $candidates,
            function (array $candidate) use ($tokens): bool {
                $studentTokens = explode(' ', $candidate['norm']);

                return array_diff($tokens, $studentTokens) === [];
            },
        ));

        if (count($tokenMatches) === 1) {
            return $tokenMatches[0]['student'];
        }

        $matches = match (true) {
            $exact !== [] => $exact,
            $prefix !== [] => $prefix,
            default => $tokenMatches,
        };

        $names = array_map(fn (array $candidate) => $candidate['student']->name, $matches);

        throw new RuntimeException(
            "Nama '{$name}' pada {$context} tidak cocok dengan tepat satu siswa."
            .($names === [] ? '' : ' Kandidat: '.implode(', ', $names).'.')
        );
    }

    /**
     * Menormalkan nama agar toleran terhadap perbedaan penulisan di kedua workbook.
     */
    private function normalizeName(string $name): string
    {
        // Samakan huruf, buang karakter non-alfanumerik, dan seragamkan variasi nama "Muhammad".
        $name = Str::lower(trim($name));
        $name = (string) preg_replace('/[^a-z0-9 ]/', ' ', $name);
        $name = (string) preg_replace('/\b(muhammad|muhamad|mohammad|mohamad)\b/', 'm', $name);
        $name = (string) preg_replace('/\s+/', ' ', $name);

        return trim($name);
    }
}
