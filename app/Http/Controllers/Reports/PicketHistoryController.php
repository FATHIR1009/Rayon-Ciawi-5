<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\PicketAttendance;
use App\Support\PicketDay;
use App\Support\PicketReportMessage;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PicketHistoryController extends Controller
{
    /**
     * Display read-only rayon picket reports.
     */
    public function index(Request $request): View
    {
        $latestDate = PicketAttendance::query()->max('report_date');

        $date = PicketDay::parse($request->query('date'))
            ?? PicketDay::parse($latestDate)
            ?? PicketDay::defaultDate();

        $records = $date
            ? PicketAttendance::query()
                ->with(['schedule.students', 'student.position', 'reportedBy.student'])
                ->whereDate('report_date', $date->toDateString())
                ->orderBy('schedule_id')
                ->orderBy('id')
                ->get()
                ->groupBy('schedule_id')
            : collect();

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
