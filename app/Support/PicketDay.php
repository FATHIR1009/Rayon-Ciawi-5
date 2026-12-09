<?php

namespace App\Support;

use App\Models\Schedule;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Helper untuk menghitung tanggal dan hari piket sekolah.
 */
class PicketDay
{
    /**
     * Zona waktu sekolah yang dipakai untuk menentukan arti "hari ini".
     */
    public const TIMEZONE = 'Asia/Jakarta';

    /**
     * Menentukan nama hari piket dalam bahasa Indonesia untuk sebuah tanggal, atau null saat akhir pekan.
     */
    public static function nameFor(CarbonInterface|string $date): ?string
    {
        $date = $date instanceof CarbonInterface ? $date : CarbonImmutable::parse($date);

        // Hanya Senin-Jumat (ISO 1-5) yang dianggap hari piket.
        if ($date->dayOfWeekIso < 1 || $date->dayOfWeekIso > 5) {
            return null;
        }

        return Schedule::PICKET_DAYS[$date->dayOfWeekIso - 1];
    }

    /**
     * Menentukan apakah sebuah tanggal termasuk hari piket.
     */
    public static function isPicketDate(CarbonInterface|string $date): bool
    {
        return self::nameFor($date) !== null;
    }

    /**
     * Mengurai nilai query berformat Y-m-d, dan mengembalikan null bila tidak valid.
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

        // Tolak tanggal yang berubah formatnya, misalnya "2026-02-31".
        return $date->format('Y-m-d') === $value ? $date->startOfDay() : null;
    }

    /**
     * Mengembalikan tanggal hari ini menurut zona waktu sekolah.
     */
    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE)->startOfDay();
    }

    /**
     * Laporan hanya boleh diisi untuk hari ini atau kemarin.
     */
    public static function canEdit(CarbonInterface|string $date): bool
    {
        $date = ($date instanceof CarbonInterface ? $date : CarbonImmutable::parse($date))->startOfDay();

        return self::isPicketDate($date)
            && $date->gte(self::today()->subDay())
            && $date->lte(self::today());
    }

    /**
     * Tanggal paling relevan untuk dibuka secara default: hari ini, atau kemarin
     * bila hari ini akhir pekan. Null jika keduanya bukan hari piket.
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
     * Menentukan tanggal terdekat untuk sebuah nama hari piket. Hari ini dipakai
     * bila harinya cocok, selain itu diambil kemunculan berikutnya.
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

        // Hitung selisih hari menuju kemunculan berikutnya dalam siklus 7 hari.
        $diff = ($index + 1 - $from->dayOfWeekIso + 7) % 7;

        return $from->addDays($diff);
    }

    /**
     * Hari Senin yang memulai minggu piket yang sedang menjadi fokus.
     */
    public static function focusWeekStart(): CarbonImmutable
    {
        return self::focusDate()->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
    }

    /**
     * Menentukan tanggal sebuah hari piket di dalam minggu Senin-Jumat yang sedang difokuskan.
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
     * Menentukan apakah sebuah hari piket di minggu fokus sudah terlewati.
     */
    public static function isPassedInFocusWeek(string $day): bool
    {
        $date = self::dateForDay($day);

        return $date !== null && $date->lt(self::today());
    }

    /**
     * Tanggal piket paling relevan: hari ini bila hari sekolah, jika tidak
     * hari piket berikutnya (Senin setelah akhir pekan).
     */
    public static function focusDate(): CarbonImmutable
    {
        $date = self::today();

        // Maju satu hari sampai menemukan hari piket terdekat.
        while (! self::isPicketDate($date)) {
            $date = $date->addDay();
        }

        return $date;
    }

    /**
     * Nama hari piket untuk tanggal fokus.
     */
    public static function focusDay(): ?string
    {
        return self::nameFor(self::focusDate());
    }

    /**
     * Memformat tanggal menjadi label bahasa Indonesia, misalnya "Senin, 7 Desember 2026".
     */
    public static function label(CarbonInterface|string $date): string
    {
        $date = $date instanceof CarbonInterface ? $date : CarbonImmutable::parse($date, self::TIMEZONE);

        return $date->locale('id')->translatedFormat('l, j F Y');
    }
}
