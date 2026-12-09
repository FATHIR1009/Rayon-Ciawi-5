<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Helper untuk menentukan tahun ajaran sekolah yang berjalan.
 */
final class AcademicYear
{
    /**
     * Menentukan label tahun ajaran untuk tanggal tertentu (Juli - Juni).
     */
    public static function forDate(?CarbonInterface $date = null): string
    {
        $date ??= now();

        // Tahun ajaran dimulai bulan Juli, jadi Januari-Juni masih masuk tahun sebelumnya.
        $start = $date->month >= 7 ? $date->year : $date->year - 1;

        return $start.'/'.($start + 1);
    }

    /**
     * Menentukan label tahun ajaran yang sedang berjalan.
     */
    public static function current(): string
    {
        return self::forDate();
    }

    /**
     * Daftar pilihan tahun ajaran, dimulai dari yang terbaru.
     *
     * @return array<int, string>
     */
    public static function options(int $back = 3): array
    {
        $start = (int) substr(self::current(), 0, 4);

        // Susun tahun ajaran mundur sebanyak jumlah yang diminta.
        $options = [];
        for ($offset = 0; $offset < $back; $offset++) {
            $year = $start - $offset;
            $options[] = $year.'/'.($year + 1);
        }

        return $options;
    }
}
