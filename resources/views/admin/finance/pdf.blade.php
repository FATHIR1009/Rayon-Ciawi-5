<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Keuangan Rayon Ciawi 5</title>
    <style>
        @page {
            margin: 26px 28px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            color: #1E2B49;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9px;
            margin: 0;
        }

        .brand {
            border-bottom: 3px solid #304970;
            padding-bottom: 8px;
        }

        .brand-title {
            color: #304970;
            font-size: 16px;
            font-weight: bold;
        }

        .brand-subtitle {
            color: #6B7C96;
            font-size: 9px;
            margin-top: 2px;
        }

        h1 {
            font-size: 14px;
            margin: 14px 0 4px;
        }

        .period {
            color: #6B7C96;
            font-size: 9px;
            margin-bottom: 12px;
        }

        table.meta {
            border-collapse: collapse;
            margin-bottom: 12px;
            width: 100%;
        }

        table.meta td {
            font-size: 9px;
            padding: 2px 0;
            vertical-align: top;
        }

        table.meta td.label {
            color: #6B7C96;
            width: 80px;
        }

        table.meta td.value {
            font-weight: bold;
            width: 150px;
        }

        table.data {
            border-collapse: collapse;
            width: 100%;
        }

        table.data th {
            background-color: #304970;
            border: 1px solid #304970;
            color: #FFFFFF;
            font-size: 8px;
            padding: 5px 4px;
            text-align: left;
            text-transform: uppercase;
        }

        table.data td {
            border: 1px solid #D7DEE8;
            font-size: 8px;
            padding: 4px;
        }

        table.data tbody tr:nth-child(even) td {
            background-color: #F7F9FC;
        }

        table.data tr.unpaid td {
            background-color: #FDECEC;
        }

        table.data td.center {
            text-align: center;
        }

        table.data td.amount {
            text-align: right;
            white-space: nowrap;
        }

        table.data td.total-label {
            font-weight: bold;
            text-align: right;
        }

        table.data tfoot td {
            background-color: #E8EDF4;
            border: 1px solid #C9D3E0;
            font-size: 8px;
            font-weight: bold;
            padding: 5px 4px;
        }

        .footer {
            color: #6B7C96;
            font-size: 8px;
            margin-top: 12px;
            text-align: right;
        }
    </style>
</head>
<body>
    @php
        $typeLabels = [
            'all' => 'Semua Transaksi',
            'kas' => 'Kas Mingguan',
            'infaq' => 'Infaq',
        ];
        $typeLabel = $typeLabels[$filters['type']] ?? 'Semua Transaksi';
        $showCash = $filters['type'] !== 'infaq';
        $showInfaq = $filters['type'] !== 'kas';
        $sum = fn (string $key): float => (float) $students->sum($key);
        $format = fn ($value): string => 'Rp ' . number_format((float) $value, 0, ',', '.');
        $columnCount = 5 + ($showCash ? 3 : 0) + ($showInfaq ? 3 : 0);
    @endphp

    <div class="brand">
        <div class="brand-title">Rayon Ciawi 5</div>
        <div class="brand-subtitle">Sistem Informasi Rayon</div>
    </div>

    <h1>Rekap Keuangan</h1>
    <p class="period">
        Periode {{ date('d/m/Y', strtotime($filters['from'])) }} &ndash; {{ date('d/m/Y', strtotime($filters['to'])) }}
    </p>

    <table class="meta">
        <tr>
            <td class="label">Kelas</td>
            <td class="value">{{ $filters['class'] !== '' ? $filters['class'] : 'Semua Kelas' }}</td>
            <td class="label">Jenis Laporan</td>
            <td class="value">{{ $typeLabel }}</td>
        </tr>
        <tr>
            <td class="label">Jumlah Siswa</td>
            <td class="value">{{ $students->count() }} siswa</td>
            <td class="label">Dicetak</td>
            <td class="value">{{ now()->format('d/m/Y H:i') }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 28px;">No</th>
                <th>NIS</th>
                <th>Nama</th>
                <th>Kelas</th>
                <th>Jabatan</th>
                @if ($showCash)
                    <th>Kas Lunas</th>
                    <th>Tunggakan</th>
                    <th>Minggu Lunas</th>
                @endif
                @if ($showInfaq)
                    <th>Infaq Berbagi</th>
                    <th>Infaq Masjid</th>
                    <th>Total Infaq</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse ($students as $index => $student)
                <tr class="{{ (float) $student->cash_unpaid > 0 ? 'unpaid' : '' }}">
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $student->nis }}</td>
                    <td>{{ $student->name }}</td>
                    <td>{{ $student->class }}</td>
                    <td>{{ $student->position?->name ?? '-' }}</td>
                    @if ($showCash)
                        <td class="amount">{{ $format($student->cash_paid) }}</td>
                        <td class="amount">{{ $format($student->cash_unpaid) }}</td>
                        <td class="center">{{ (int) $student->weeks_paid }} minggu</td>
                    @endif
                    @if ($showInfaq)
                        <td class="amount">{{ $format($student->infaq_berbagi) }}</td>
                        <td class="amount">{{ $format($student->infaq_masjid) }}</td>
                        <td class="amount">{{ $format((float) $student->infaq_berbagi + (float) $student->infaq_masjid) }}</td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td class="center" colspan="{{ $columnCount }}">Belum ada data siswa pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
        @if ($students->isNotEmpty())
            <tfoot>
                <tr>
                    <td class="total-label" colspan="5">Total</td>
                    @if ($showCash)
                        <td class="amount">{{ $format($sum('cash_paid')) }}</td>
                        <td class="amount">{{ $format($sum('cash_unpaid')) }}</td>
                        <td class="center">{{ (int) $sum('weeks_paid') }} minggu</td>
                    @endif
                    @if ($showInfaq)
                        <td class="amount">{{ $format($sum('infaq_berbagi')) }}</td>
                        <td class="amount">{{ $format($sum('infaq_masjid')) }}</td>
                        <td class="amount">{{ $format($sum('infaq_berbagi') + $sum('infaq_masjid')) }}</td>
                    @endif
                </tr>
            </tfoot>
        @endif
    </table>

    <p class="footer">Dicetak dari Sistem Informasi Rayon Ciawi 5</p>
</body>
</html>
