<?php

namespace Tests\Unit;

use App\Support\PicketWeek;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PicketWeekTest extends TestCase
{
    /**
     * @return array<string, array{string, int}>
     */
    public static function weekProvider(): array
    {
        return [
            'anchor' => ['2026-08-17', 1],
            'week 2' => ['2026-08-24', 2],
            'week 3' => ['2026-08-31', 3],
            'week 4' => ['2026-09-07', 4],
            'cycle repeats' => ['2026-09-14', 1],
            'end of year' => ['2026-12-28', 4],
            'next year' => ['2027-01-04', 1],
        ];
    }

    #[DataProvider('weekProvider')]
    public function test_it_resolves_the_rotating_week(string $date, int $expected): void
    {
        $this->assertSame($expected, PicketWeek::weekNumber($date));
    }

    public function test_it_rotates_rayon_tasks_by_position(): void
    {
        $this->assertSame('Pel', PicketWeek::taskFor(1, '2026-08-17'));
        $this->assertSame('Nyapu', PicketWeek::taskFor(1, '2026-08-24'));
        $this->assertSame('Kaca Luar', PicketWeek::taskFor(1, '2026-08-31'));
        $this->assertSame('Kaca Dalam', PicketWeek::taskFor(1, '2026-09-07'));

        $this->assertSame('Kaca Dalam', PicketWeek::taskFor(4, '2026-08-17'));
        $this->assertSame('Pel', PicketWeek::taskFor(4, '2026-08-24'));
    }

    public function test_unknown_position_has_no_task(): void
    {
        $this->assertNull(PicketWeek::taskFor(8, '2026-08-17'));
    }

    public function test_it_resolves_the_picket_week_start_and_range(): void
    {
        $this->assertSame('2026-12-07', PicketWeek::weekStart('2026-12-09')->format('Y-m-d'));
        $this->assertSame('7–11 Desember 2026', PicketWeek::weekRangeLabel('2026-12-09'));
    }

    public function test_it_labels_a_range_that_crosses_the_year(): void
    {
        $this->assertSame('28 Desember 2026 – 1 Januari 2027', PicketWeek::weekRangeLabel('2026-12-31'));
    }
}
