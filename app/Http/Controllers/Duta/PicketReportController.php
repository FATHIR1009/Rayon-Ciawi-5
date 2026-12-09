<?php

namespace App\Http\Controllers\Duta;

use App\Http\Controllers\Controller;
use App\Models\PicketAttendance;
use App\Models\Schedule;
use App\Support\PicketDay;
use App\Support\PicketReportMessage;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Mengelola laporan piket rayon duta kebersihan, mulai dari form
 * pengisian kehadiran hingga riwayat laporan.
 */
class PicketReportController extends Controller
{
    /**
     * Menampilkan formulir laporan piket rayon beserta riwayatnya.
     */
    public function index(Request $request): View
    {
        // Tentukan tanggal laporan dari query string, atau pakai tanggal default.
        $date = PicketDay::parse($request->query('date')) ?? PicketDay::defaultDate();
        $dayName = $date ? PicketDay::nameFor($date) : null;

        $schedules = collect();
        $attendances = collect();

        if ($date && $dayName) {
            // Ambil jadwal piket rayon pada hari tersebut beserta siswa yang diurutkan namanya.
            $schedules = Schedule::query()
                ->rayon()
                ->where('day', $dayName)
                ->with(['students' => fn ($query) => $query->orderBy('name')])
                ->orderBy('id')
                ->get();

            // Ambil kehadiran pada tanggal tersebut, lalu indeks per jadwal dan siswa.
            $attendances = PicketAttendance::query()
                ->with(['schedule', 'student', 'reportedBy.student'])
                ->whereDate('report_date', $date->toDateString())
                ->get()
                ->keyBy(fn (PicketAttendance $attendance) => $attendance->schedule_id.'-'.$attendance->student_id);
        }

        // Rekap empat belas tanggal laporan terakhir beserta jumlah hadirnya.
        $history = PicketAttendance::query()
            ->selectRaw('report_date, COUNT(*) as total, SUM(CASE WHEN is_present = 1 THEN 1 ELSE 0 END) as present')
            ->groupBy('report_date')
            ->orderByDesc('report_date')
            ->limit(14)
            ->get();

        $canEdit = $date ? PicketDay::canEdit($date) : false;
        $hasReport = $attendances->isNotEmpty();
        $reporter = $attendances->first()?->reportedBy;
        $reporterName = $reporter?->student?->name ?? $reporter?->username;
        $whatsappText = $hasReport && $date
            ? PicketReportMessage::make($date, $attendances->values(), $reporterName)
            : null;

        // "mode=view" menampilkan laporan tersimpan tanpa membuka editor, tetapi
        // tanggal tanpa laporan selalu mulai dalam mode edit agar bisa diisi.
        $editing = $canEdit && ! ($request->query('mode') === 'view' && $hasReport);

        return view('duta.reports.index', [
            'date' => $date,
            'dayName' => $dayName,
            'schedules' => $schedules,
            'attendances' => $attendances,
            'history' => $history,
            'canEdit' => $canEdit,
            'editing' => $editing,
            'hasReport' => $hasReport,
            'reporterName' => $reporterName,
            'whatsappText' => $whatsappText,
        ]);
    }

    /**
     * Menyimpan atau memperbarui laporan kehadiran piket rayon pada suatu hari.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'report_date' => ['required', 'date_format:Y-m-d'],
            'attendance' => ['nullable', 'array'],
        ], [
            'report_date.required' => 'Tanggal laporan wajib diisi.',
            'report_date.date_format' => 'Format tanggal laporan tidak valid.',
        ]);

        $date = CarbonImmutable::parse($data['report_date'], PicketDay::TIMEZONE)->startOfDay();

        // Laporan hanya boleh diisi untuk hari ini atau kemarin pada hari kerja.
        if (! PicketDay::canEdit($date)) {
            throw ValidationException::withMessages([
                'report_date' => 'Laporan hanya dapat diisi untuk hari ini atau kemarin, pada hari Senin sampai Jumat.',
            ]);
        }

        $dayName = PicketDay::nameFor($date);

        // Ambil jadwal rayon pada hari laporan beserta siswanya.
        $schedules = Schedule::query()
            ->rayon()
            ->where('day', $dayName)
            ->with('students')
            ->get();

        $submitted = collect($data['attendance'] ?? []);

        $total = 0;
        $present = 0;

        DB::transaction(function () use ($schedules, $submitted, $date, &$total, &$present) {
            foreach ($schedules as $schedule) {
                // Ubah id siswa yang dicentang menjadi koleksi integer.
                $checkedIds = collect($submitted->get($schedule->id, []))
                    ->keys()
                    ->map(fn ($id) => (int) $id);

                foreach ($schedule->students as $student) {
                    $isPresent = $checkedIds->contains($student->id);

                    // Simpan atau perbarui status kehadiran tiap siswa pada tanggal ini.
                    PicketAttendance::updateOrCreate(
                        [
                            'schedule_id' => $schedule->id,
                            'student_id' => $student->id,
                            'report_date' => $date->toDateString(),
                        ],
                        [
                            'is_present' => $isPresent,
                            'reported_by' => Auth::id(),
                        ],
                    );

                    $total++;

                    if ($isPresent) {
                        $present++;
                    }
                }
            }
        });

        if ($total === 0) {
            return redirect()
                ->route('duta.reports.index', ['date' => $date->toDateString()])
                ->with('error', 'Belum ada siswa yang dijadwalkan piket rayon pada hari tersebut.');
        }

        return redirect()
            ->route('duta.reports.index', ['date' => $date->toDateString()])
            ->with('status', "Laporan piket tersimpan: {$present} dari {$total} siswa hadir.");
    }
}
