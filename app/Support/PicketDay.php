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
}
