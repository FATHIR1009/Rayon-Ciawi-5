<?php

namespace Tests\Unit;

use App\Support\PicketDay;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PicketDayTest extends TestCase
{
    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function nearestDateProvider(): array
    {
        return [
            'monday from saturday' => ['Senin', '2026-12-05', '2026-12-07'],
            'wednesday from saturday' => ['Rabu', '2026-12-05', '2026-12-09'],
            'friday from saturday' => ['Jumat', '2026-12-05', '2026-12-11'],
            'today counts' => ['Senin', '2026-12-07', '2026-12-07'],
            'monday from tuesday' => ['Senin', '2026-12-08', '2026-12-14'],
        ];
    }

    #[DataProvider('nearestDateProvider')]
    public function test_it_finds_the_nearest_date_for_a_day(string $day, string $from, string $expected): void
    {
        $this->assertSame($expected, PicketDay::nextDateForDay($day, $from)?->toDateString());
    }

    public function test_it_returns_null_for_an_unknown_day(): void
    {
        $this->assertNull(PicketDay::nextDateForDay('Bulanan', '2026-12-05'));
    }

    public function test_it_formats_an_indonesian_date_label(): void
    {
        $this->assertSame('Senin, 7 Desember 2026', PicketDay::label('2026-12-07'));
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function focusProvider(): array
    {
        return [
            'school day' => ['2026-12-09 09:00', '2026-12-09', 'Rabu'],
            'saturday' => ['2026-12-05 09:00', '2026-12-07', 'Senin'],
            'sunday' => ['2026-12-06 09:00', '2026-12-07', 'Senin'],
        ];
    }

    #[DataProvider('focusProvider')]
    public function test_it_focuses_on_today_or_the_next_picket_day(string $now, string $expectedDate, string $expectedDay): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse($now, PicketDay::TIMEZONE));

        $this->assertSame($expectedDate, PicketDay::focusDate()->toDateString());
        $this->assertSame($expectedDay, PicketDay::focusDay());
    }
}
