<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class PicketWeek
{
    /**
     * The four-week rayon task rotation starts on this Monday, matching the
     * "JADWAL TANGGAL PIKET WC" table in the imported workbook.
     */
    public const ANCHOR = '2026-08-17';

    public const WEEKS = 4;

    /**
     * Rayon tasks for each position and week (1-4), matching the workbook.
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
     * Resolve the rotating week number (1-4) for a date.
     */
    public static function weekNumber(CarbonInterface|string $date): int
    {
        $date = $date instanceof CarbonInterface
            ? $date
            : CarbonImmutable::parse($date, PicketDay::TIMEZONE);

        $anchor = CarbonImmutable::parse(self::ANCHOR, PicketDay::TIMEZONE)->startOfDay();

        $days = (int) $anchor->diffInDays($date->startOfDay(), false);
        $weeks = intdiv($days, 7);

        return (($weeks % self::WEEKS) + self::WEEKS) % self::WEEKS + 1;
    }

    /**
     * Resolve the current week number.
     */
    public static function currentWeek(): int
    {
        return self::weekNumber(PicketDay::today());
    }

    /**
     * Resolve the Monday that starts the picket week for a date.
     */
    public static function weekStart(CarbonInterface|string $date): CarbonImmutable
    {
        $date = $date instanceof CarbonInterface
            ? CarbonImmutable::instance($date)
            : CarbonImmutable::parse($date, PicketDay::TIMEZONE);

        return $date->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
    }

    /**
     * Label the Monday-Friday picket week, for example "7–11 Desember 2026".
     */
    public static function weekRangeLabel(CarbonInterface|string $date): string
    {
        $start = self::weekStart($date);
        $end = $start->addDays(4);

        if ($start->year !== $end->year) {
            return $start->locale('id')->translatedFormat('j F Y').' – '.$end->locale('id')->translatedFormat('j F Y');
        }

        if ($start->format('Y-m') === $end->format('Y-m')) {
            return $start->locale('id')->format('j').'–'.$end->locale('id')->translatedFormat('j F Y');
        }

        return $start->locale('id')->translatedFormat('j F').' – '.$end->locale('id')->translatedFormat('j F Y');
    }

    /**
     * Resolve the rayon task for a position on a date.
     */
    public static function taskFor(int $position, CarbonInterface|string $date): ?string
    {
        return self::taskForWeek($position, self::weekNumber($date));
    }

    /**
     * Resolve the rayon task for a position in a specific week.
     */
    public static function taskForWeek(int $position, int $week): ?string
    {
        return self::RAYON_TASKS[$position][$week - 1] ?? null;
    }

    public static function activeMatrix(): array
    {
        return self::RAYON_TASKS;
    }
}
