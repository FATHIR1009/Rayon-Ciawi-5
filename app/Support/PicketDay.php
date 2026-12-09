<?php

namespace App\Support;

use App\Models\Schedule;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class PicketDay
{
    /**
     * School timezone used to decide what "today" means.
     */
    public const TIMEZONE = 'Asia/Jakarta';

    /**
     * Resolve the Indonesian picket day name for a date, or null on weekends.
     */
    public static function nameFor(CarbonInterface|string $date): ?string
    {
        $date = $date instanceof CarbonInterface ? $date : CarbonImmutable::parse($date);

        if ($date->dayOfWeekIso < 1 || $date->dayOfWeekIso > 5) {
            return null;
        }

        return Schedule::PICKET_DAYS[$date->dayOfWeekIso - 1];
    }

    public static function isPicketDate(CarbonInterface|string $date): bool
    {
        return self::nameFor($date) !== null;
    }

    /**
     * Parse a Y-m-d query value, returning null when it is invalid.
     */
    public static function parse(?string $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            $date = CarbonImmutable::parse($value, self::TIMEZONE);
        } catch (\Exception) {
            return null;
        }

        return $date->format('Y-m-d') === $value ? $date->startOfDay() : null;
    }

    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE)->startOfDay();
    }

    /**
     * Reports may only be filled for today or yesterday.
     */
    public static function canEdit(CarbonInterface|string $date): bool
    {
        $date = ($date instanceof CarbonInterface ? $date : CarbonImmutable::parse($date))->startOfDay();

        return self::isPicketDate($date)
            && $date->gte(self::today()->subDay())
            && $date->lte(self::today());
    }

    /**
     * The most relevant date to open by default: today, or yesterday when
     * today is a weekend. Null when neither day is a picket day.
     */
    public static function defaultDate(): ?CarbonImmutable
    {
        $today = self::today();

        if (self::isPicketDate($today)) {
            return $today;
        }

        $yesterday = $today->subDay();

        return self::isPicketDate($yesterday) ? $yesterday : null;
    }

    /**
     * Resolve the nearest date for a picket day name. Today counts when the
     * weekday matches, otherwise the next occurrence is returned.
     */
    public static function nextDateForDay(string $day, CarbonInterface|string|null $from = null): ?CarbonImmutable
    {
        $index = array_search($day, Schedule::PICKET_DAYS, true);

        if ($index === false) {
            return null;
        }

        $from = match (true) {
            $from instanceof CarbonInterface => CarbonImmutable::instance($from),
            is_string($from) => CarbonImmutable::parse($from, self::TIMEZONE),
            default => self::today(),
        };

        $from = $from->startOfDay();
        $diff = ($index + 1 - $from->dayOfWeekIso + 7) % 7;

        return $from->addDays($diff);
    }

    /**
     * The Monday that starts the picket week currently in focus.
     */
    public static function focusWeekStart(): CarbonImmutable
    {
        return self::focusDate()->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
    }

    /**
     * Resolve the date of a picket day within the focused Monday-Friday week.
     */
    public static function dateForDay(string $day): ?CarbonImmutable
    {
        $index = array_search($day, Schedule::PICKET_DAYS, true);

        if ($index === false) {
            return null;
        }

        return self::focusWeekStart()->addDays($index);
    }

    /**
     * Determine whether a picket day in the focused week has already passed.
     */
    public static function isPassedInFocusWeek(string $day): bool
    {
        $date = self::dateForDay($day);

        return $date !== null && $date->lt(self::today());
    }

    /**
     * The most relevant picket date: today when it is a school day, otherwise
     * the next picket day (Monday after a weekend).
     */
    public static function focusDate(): CarbonImmutable
    {
        $date = self::today();

        while (! self::isPicketDate($date)) {
            $date = $date->addDay();
        }

        return $date;
    }

    /**
     * The picket day name for the focus date.
     */
    public static function focusDay(): ?string
    {
        return self::nameFor(self::focusDate());
    }

    /**
     * Format a date as an Indonesian label, for example "Senin, 7 Desember 2026".
     */
    public static function label(CarbonInterface|string $date): string
    {
        $date = $date instanceof CarbonInterface ? $date : CarbonImmutable::parse($date, self::TIMEZONE);

        return $date->locale('id')->translatedFormat('l, j F Y');
    }
}
