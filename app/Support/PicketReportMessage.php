<?php

namespace App\Support;

use App\Models\PicketAttendance;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class PicketReportMessage
{
    /**
     * Build a WhatsApp-friendly recap of a rayon picket report.
     *
     * @param  Collection<int, PicketAttendance>  $attendances
     */
    public static function make(CarbonInterface $date, Collection $attendances, ?string $reporterName = null): string
    {
        $attendances = $attendances->filter()->values();

        if ($attendances->isEmpty()) {
            return '';
        }

        $lines = [
            '*LAPORAN PIKET RAYON CIAWI 5*',
            PicketDay::label($date),
            '',
        ];

        foreach ($attendances->groupBy('schedule_id') as $rows) {
            $schedule = $rows->first()->schedule;

            $lines[] = '*'.($schedule?->task_type ?? 'Piket Rayon').'*';

            if (filled($schedule?->location_detail)) {
                $lines[] = $schedule->location_detail;
            }

            foreach ($rows->sortBy(fn (PicketAttendance $attendance) => $attendance->student?->name ?? '') as $attendance) {
                $lines[] = ($attendance->is_present ? 'Hadir' : 'Tidak hadir').': '.($attendance->student?->name ?? 'Siswa');
            }

            $lines[] = '';
        }

        $present = $attendances->where('is_present', true)->count();
        $lines[] = 'Hadir: '.$present.'/'.$attendances->count().' siswa';

        if (filled($reporterName)) {
            $lines[] = 'Dilaporkan oleh: '.$reporterName;
        }

        return trim(implode("\n", $lines));
    }
}
