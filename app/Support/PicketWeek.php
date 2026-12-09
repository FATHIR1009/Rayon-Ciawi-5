<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Helper untuk menghitung minggu rotasi dan tugas piket rayon.
 */
class PicketWeek
{
    /**
     * Rotasi tugas rayon empat minggu dimulai pada Senin ini, mengikuti tabel
     * "JADWAL TANGGAL PIKET WC" pada workbook yang diimpor.
     */
    public const ANCHOR = '2026-08-17';

    /**
     * Jumlah minggu dalam satu siklus rotasi tugas rayon.
     */
    public const WEEKS = 4;

    /**
     * Tugas rayon untuk tiap posisi dan minggu (1-4), mengikuti workbook.
     *
     * @var array<int, array<int, string>>
     */
    public const RAYON_TASKS = [
        1 => ['Pel', 'Nyapu', 'Kaca Luar', 'Kaca Dalam'],
        2 => ['Nyapu', 'Kaca Luar', 'Kaca Dalam', 'Pel'],
        3 => ['Kaca Luar', 'Kaca Dalam', 'Pel', 'Nyapu'],
        4 => ['Kaca Dalam', 'Pel', 'Nyapu', 'Kaca Luar'],
        5 => ['Pel', 'Nyapu', 'Kaca Luar', 'Kaca Dalam'],
        6 => ['Nyapu', 'Kaca Luar', 'Kaca Dalam', 'Pel'],
        7 => ['Kaca Luar', 'Kaca Dalam', 'Pel', 'Nyapu'],
    ];

    /**
     * Menentukan nomor minggu rotasi (1-4) untuk sebuah tanggal.
     */
    public static function weekNumber(CarbonInterface|string $date): int
    {
        $date = $date instanceof CarbonInterface
            ? $date
            : CarbonImmutable::parse($date, PicketDay::TIMEZONE);

        $anchor = CarbonImmutable::parse(self::ANCHOR, PicketDay::TIMEZONE)->startOfDay();

        // Hitung jumlah minggu sejak tanggal acuan, lalu bungkus ke dalam siklus 4 minggu.
        $days = (int) $anchor->diffInDays($date->startOfDay(), false);
        $weeks = intdiv($days, 7);

        return (($weeks % self::WEEKS) + self::WEEKS) % self::WEEKS + 1;
    }

    /**
     * Menentukan nomor minggu rotasi saat ini.
     */
    public static function currentWeek(): int
    {
        return self::weekNumber(PicketDay::today());
    }

    /**
     * Menentukan hari Senin yang memulai minggu piket untuk sebuah tanggal.
     */
    public static function weekStart(CarbonInterface|string $date): CarbonImmutable
    {
        $date = $date instanceof CarbonInterface
            ? CarbonImmutable::instance($date)
            : CarbonImmutable::parse($date, PicketDay::TIMEZONE);

        return $date->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
    }

    /**
     * Memberi label minggu piket Senin-Jumat, misalnya "7–11 Desember 2026".
     */
    public static function weekRangeLabel(CarbonInterface|string $date): string
    {
        $start = self::weekStart($date);
        $end = $start->addDays(4);

        // Tanggal melewati pergantian tahun.
        if ($start->year !== $end->year) {
            return $start->locale('id')->translatedFormat('j F Y').' – '.$end->locale('id')->translatedFormat('j F Y');
        }

        // Masih di bulan yang sama: cukup tampilkan satu nama bulan.
        if ($start->format('Y-m') === $end->format('Y-m')) {
            return $start->locale('id')->format('j').'–'.$end->locale('id')->translatedFormat('j F Y');
        }

        return $start->locale('id')->translatedFormat('j F').' – '.$end->locale('id')->translatedFormat('j F Y');
    }

    /**
     * Menentukan tugas rayon untuk sebuah posisi pada tanggal tertentu.
     */
    public static function taskFor(int $position, CarbonInterface|string $date): ?string
    {
        return self::taskForWeek($position, self::weekNumber($date));
    }

    /**
     * Menentukan tugas rayon untuk sebuah posisi pada minggu tertentu.
     */
    public static function taskForWeek(int $position, int $week): ?string
    {
        return self::RAYON_TASKS[$position][$week - 1] ?? null;
    }

    /**
     * Mengembalikan matriks rotasi tugas rayon yang aktif.
     */
    public static function activeMatrix(): array
    {
        return self::RAYON_TASKS;
    }
}
