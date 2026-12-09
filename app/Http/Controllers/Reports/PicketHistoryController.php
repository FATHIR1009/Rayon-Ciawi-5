<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\PicketAttendance;
use App\Support\PicketDay;
use App\Support\PicketReportMessage;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menampilkan riwayat laporan piket rayon dalam mode baca saja.
 */
class PicketHistoryController extends Controller
{
    /**
     * Menampilkan laporan piket rayon untuk tanggal tertentu beserta riwayat tanggal sebelumnya.
     */
    public function index(Request $request): View
    {
        // Ambil tanggal laporan terbaru sebagai cadangan bila parameter tanggal kosong.
        $latestDate = PicketAttendance::query()->max('report_date');

        // Pakai tanggal dari query string, lalu fallback ke tanggal terbaru atau tanggal default.
        $date = PicketDay::parse($request->query('date'))
            ?? PicketDay::parse($latestDate)
            ?? PicketDay::defaultDate();

        // Muat catatan piket tanggal terpilih dengan eager loading relasi jadwal, siswa, dan pelapor.
        $records = $date
            ? PicketAttendance::query()
                ->with(['schedule.students', 'student.position', 'reportedBy.student'])
                ->whereDate('report_date', $date->toDateString())
                ->orderBy('schedule_id')
                ->orderBy('id')
                ->get()
                ->groupBy('schedule_id')
            : collect();

        // Ringkas 30 tanggal terakhir berisi total catatan dan jumlah yang hadir.
        $history = PicketAttendance::query()
            ->selectRaw('report_date, COUNT(*) as total, SUM(CASE WHEN is_present = 1 THEN 1 ELSE 0 END) as present')
            ->groupBy('report_date')
            ->orderByDesc('report_date')
            ->limit(30)
            ->get();

        $attendanceRows = $records->flatten();
        $reporter = $attendanceRows->first()?->reportedBy;
        $reporterName = $reporter?->student?->name ?? $reporter?->username;

        return view('reports.picket-history', [
            'date' => $date,
            'records' => $records,
            'history' => $history,
            'total' => $attendanceRows->count(),
            'present' => $attendanceRows->where('is_present', true)->count(),
            'reporterName' => $reporterName,
            'whatsappText' => $date && $attendanceRows->isNotEmpty()
                ? PicketReportMessage::make($date, $attendanceRows, $reporterName)
                : null,
        ]);
    }
}
