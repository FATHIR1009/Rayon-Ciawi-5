<?php

namespace App\Support;

use Carbon\CarbonInterface;

final class AcademicYear
{
    /**
     * Resolve the academic year label for a given date (July - June).
     */
    public static function forDate(?CarbonInterface $date = null): string
    {
        $date ??= now();

        $start = $date->month >= 7 ? $date->year : $date->year - 1;

        return $start.'/'.($start + 1);
    }

    /**
     * Resolve the current academic year label.
     */
    public static function current(): string
    {
        return self::forDate();
    }

    /**
     * List of academic year options, newest first.
     *
     * @return array<int, string>
     */
    public static function options(int $back = 3): array
    {
        $start = (int) substr(self::current(), 0, 4);

        $options = [];
        for ($offset = 0; $offset < $back; $offset++) {
            $year = $start - $offset;
            $options[] = $year.'/'.($year + 1);
        }

        return $options;
    }
}
