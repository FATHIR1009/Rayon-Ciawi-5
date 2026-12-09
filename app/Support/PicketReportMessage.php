<?php

namespace App\Support;

use App\Models\PicketAttendance;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Helper untuk menyusun pesan rekap laporan piket rayon.
 */
class PicketReportMessage
{
    /**
     * Menyusun rekap laporan piket rayon yang ramah untuk WhatsApp.
     *
     * @param  Collection<int, PicketAttendance>  $attendances
     */
    public static function make(CarbonInterface $date, Collection $attendances, ?string $reporterName = null): string
    {
        // Buang entri kosong agar hanya absensi valid yang direkap.
        $attendances = $attendances->filter()->values();

        if ($attendances->isEmpty()) {
            return '';
        }

        $lines = [
            '*LAPORAN PIKET RAYON CIAWI 5*',
            PicketDay::label($date),
            '',
        ];

        // Kelompokkan absensi per jadwal agar tiap tugas tampil sebagai satu blok.
        foreach ($attendances->groupBy('schedule_id') as $rows) {
            $schedule = $rows->first()->schedule;

            $lines[] = '*'.($schedule?->task_type ?? 'Piket Rayon').'*';

            if (filled($schedule?->location_detail)) {
                $lines[] = $schedule->location_detail;
            }

            // Urutkan nama siswa agar daftar hadir konsisten.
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
