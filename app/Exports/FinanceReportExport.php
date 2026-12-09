<?php

namespace App\Exports;

use App\Models\Student;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Mengekspor rekap keuangan siswa menjadi file XLSX, baik kas, infaq, maupun gabungan keduanya.
 */
class FinanceReportExport
{
    public const TYPE_ALL = 'all';

    public const TYPE_KAS = 'kas';

    public const TYPE_INFAQ = 'infaq';

    /**
     * Menyimpan daftar siswa dan jenis rekap yang akan diekspor.
     *
     * @param  Collection<int, Student>  $students
     */
    public function __construct(
        private readonly Collection $students,
        private readonly string $type = self::TYPE_ALL,
    ) {}

    /**
     * Mengalirkan rekap keuangan sebagai file XLSX untuk diunduh.
     */
    public function download(string $filename): StreamedResponse
    {
        $spreadsheet = $this->spreadsheet();

        // Tulis spreadsheet langsung ke output response tanpa menyimpannya ke disk.
        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Membangun isi spreadsheet rekap keuangan.
     */
    private function spreadsheet(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Keuangan');

        [$headers, $rows] = $this->columns();

        $sheet->fromArray($headers, null, 'A1');

        // Tulis satu baris data untuk setiap siswa mulai baris kedua.
        $rowNumber = 2;
        foreach ($this->students as $student) {
            $sheet->fromArray($rows($student), null, 'A'.$rowNumber);
            $rowNumber++;
        }

        $lastColumn = $sheet->getHighestColumn();
        $lastRow = max($rowNumber - 1, 1);

        // Beri gaya pada baris header: teks putih tebal dengan latar biru.
        $sheet->getStyle('A1:'.$lastColumn.'1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1:'.$lastColumn.'1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF304970');

        if ($lastRow >= 2) {
            // Terapkan format angka ribuan pada kolom nominal keuangan.
            $sheet->getStyle('E2:'.$lastColumn.$lastRow)
                ->getNumberFormat()
                ->setFormatCode('#,##0');
        }

        // Sesuaikan lebar kolom agar isi mudah dibaca.
        foreach (range('A', $lastColumn) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        // Bekukan baris header saat sheet digulir.
        $sheet->freezePane('A2');

        return $spreadsheet;
    }

    /**
     * Menentukan baris header dan callback yang memetakan satu siswa ke satu baris data.
     *
     * @return array{0: array<int, string>, 1: callable(Student): array<int, mixed>}
     */
    private function columns(): array
    {
        // Kolom identitas yang selalu muncul di semua jenis rekap.
        $identity = ['NIS', 'Nama', 'Kelas', 'Jabatan'];

        $identityValues = fn ($student): array => [
            $student->nis,
            $student->name,
            $student->class,
            $student->position?->name ?? '-',
        ];

        // Rekap khusus kas: nominal lunas, tunggakan, dan jumlah minggu lunas.
        if ($this->type === self::TYPE_KAS) {
            return [
                [...$identity, 'Kas Lunas', 'Kas Tunggakan', 'Minggu Lunas'],
                fn ($student): array => [
                    ...$identityValues($student),
                    (float) $student->cash_paid,
                    (float) $student->cash_unpaid,
                    (int) $student->weeks_paid,
                ],
            ];
        }

        // Rekap khusus infaq: nominal berbagi, masjid, dan totalnya.
        if ($this->type === self::TYPE_INFAQ) {
            return [
                [...$identity, 'Infaq Berbagi', 'Infaq Masjid', 'Total Infaq'],
                fn ($student): array => [
                    ...$identityValues($student),
                    (float) $student->infaq_berbagi,
                    (float) $student->infaq_masjid,
                    (float) $student->infaq_berbagi + (float) $student->infaq_masjid,
                ],
            ];
        }

        // Rekap gabungan: menampilkan kolom kas sekaligus infaq.
        return [
            [
                ...$identity,
                'Kas Lunas',
                'Kas Tunggakan',
                'Minggu Lunas',
                'Infaq Berbagi',
                'Infaq Masjid',
                'Total Infaq',
            ],
            fn ($student): array => [
                ...$identityValues($student),
                (float) $student->cash_paid,
                (float) $student->cash_unpaid,
                (int) $student->weeks_paid,
                (float) $student->infaq_berbagi,
                (float) $student->infaq_masjid,
                (float) $student->infaq_berbagi + (float) $student->infaq_masjid,
            ],
        ];
    }
}
