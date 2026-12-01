<?php

namespace App\Exports;

use App\Models\Student;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceReportExport
{
    public const TYPE_ALL = 'all';

    public const TYPE_KAS = 'kas';

    public const TYPE_INFAQ = 'infaq';

    /**
     * @param  Collection<int, Student>  $students
     */
    public function __construct(
        private readonly Collection $students,
        private readonly string $type = self::TYPE_ALL,
    ) {}

    /**
     * Stream the recap as an XLSX file.
     */
    public function download(string $filename): StreamedResponse
    {
        $spreadsheet = $this->spreadsheet();

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Build the spreadsheet contents.
     */
    private function spreadsheet(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Keuangan');

        [$headers, $rows] = $this->columns();

        $sheet->fromArray($headers, null, 'A1');

        $rowNumber = 2;
        foreach ($this->students as $student) {
            $sheet->fromArray($rows($student), null, 'A'.$rowNumber);
            $rowNumber++;
        }

        $lastColumn = $sheet->getHighestColumn();
        $lastRow = max($rowNumber - 1, 1);

        $sheet->getStyle('A1:'.$lastColumn.'1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1:'.$lastColumn.'1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF304970');

        if ($lastRow >= 2) {
            $sheet->getStyle('E2:'.$lastColumn.$lastRow)
                ->getNumberFormat()
                ->setFormatCode('#,##0');
        }

        foreach (range('A', $lastColumn) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $sheet->freezePane('A2');

        return $spreadsheet;
    }

    /**
     * Resolve the header row and a callback that maps a student to a row.
     *
     * @return array{0: array<int, string>, 1: callable(Student): array<int, mixed>}
     */
    private function columns(): array
    {
        $identity = ['NIS', 'Nama', 'Kelas', 'Jabatan'];

        $identityValues = fn ($student): array => [
            $student->nis,
            $student->name,
            $student->class,
            $student->position?->name ?? '-',
        ];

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
