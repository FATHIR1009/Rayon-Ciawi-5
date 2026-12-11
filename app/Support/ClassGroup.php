<?php

namespace App\Support;

use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;

/**
 * Mengelompokkan nama kelas siswa menjadi jurusan dan tingkat.
 *
 * Format yang didukung: "PPLG XI-4" (jurusan dulu) dan "XII PPLG 1" (tingkat dulu).
 */
final class ClassGroup
{
    /**
     * Urutan tingkat dari yang paling rendah.
     *
     * @var array<string, int>
     */
    private const LEVEL_ORDER = [
        'X' => 1,
        'XI' => 2,
        'XII' => 3,
    ];

    /**
     * Daftar jurusan beserta tingkat yang tersedia.
     *
     * Tingkat X dan XI selalu ditampilkan, tingkat lain ditambahkan bila ada datanya.
     *
     * @return array<string, array<int, string>>
     */
    public static function options(): array
    {
        $classes = Student::query()
            ->select('class')
            ->distinct()
            ->orderBy('class')
            ->pluck('class');

        $majors = [];
        $levels = ['X', 'XI'];

        foreach ($classes as $class) {
            [$major, $level] = self::parse((string) $class);

            if ($major === null || $level === null) {
                continue;
            }

            $majors[$major] = true;
            $levels[] = $level;
        }

        $levels = array_values(array_unique($levels));
        usort($levels, fn (string $a, string $b): int => (self::LEVEL_ORDER[$a] ?? 99) <=> (self::LEVEL_ORDER[$b] ?? 99));

        $majorNames = array_keys($majors);
        sort($majorNames);

        return array_fill_keys($majorNames, $levels);
    }

    /**
     * Terapkan filter jurusan/tingkat pada query siswa.
     *
     * Nilai filter berbentuk "PPLG|XI".
     */
    public static function apply(Builder $query, string $value): void
    {
        [$major, $level] = array_pad(explode('|', $value, 2), 2, '');

        $major = trim($major);
        $level = trim($level);

        if ($major === '') {
            return;
        }

        // Tanpa tingkat: cocokkan semua kelas milik jurusan tersebut di kedua format.
        if ($level === '') {
            $query->where(function (Builder $query) use ($major): void {
                $query->where('class', 'like', "{$major} %")
                    ->orWhere('class', 'like', "% {$major} %")
                    ->orWhere('class', 'like', "% {$major}");
            });

            return;
        }

        $query->where(function (Builder $query) use ($major, $level): void {
            $query->where('class', 'like', "{$major} {$level}-%")
                ->orWhere('class', 'like', "{$level} {$major} %");
        });
    }

    /**
     * Pisahkan nama kelas menjadi jurusan dan tingkat.
     *
     * @return array{0: string|null, 1: string|null}
     */
    private static function parse(string $class): array
    {
        $class = trim($class);

        // Format "PPLG XI-4".
        if (preg_match('/^(?<major>\S+)\s+(?<level>XII|XI|X)-(?<number>\d+)$/', $class, $matches) === 1) {
            return [$matches['major'], $matches['level']];
        }

        // Format "XII PPLG 1" atau "XII PPLG".
        if (preg_match('/^(?<level>XII|XI|X)\s+(?<major>\S+)(?:\s+\d+)?$/', $class, $matches) === 1) {
            return [$matches['major'], $matches['level']];
        }

        return [null, null];
    }
}
