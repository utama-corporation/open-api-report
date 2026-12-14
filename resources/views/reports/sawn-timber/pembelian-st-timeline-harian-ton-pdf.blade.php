<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif:ital,wght@0,100..900;1,100..900&display=swap"
        rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
        }

        @page {
            margin: 14mm 10mm 14mm 10mm;
            footer: html_reportFooter;
        }

        body {
            margin: 0;
            font-family: "Noto Serif", serif;
            font-size: 10px;
            line-height: 1.15;
            color: #000;
        }

        .report-title {
            text-align: center;
            margin: 0;
            font-size: 16px;
            font-weight: bold;
        }

        .report-subtitle {
            text-align: center;
            margin: 2px 0 20px 0;
            font-size: 12px;
            color: #636466;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #000;
            table-layout: fixed;
        }

        thead {
            display: table-header-group;
        }

        tfoot {
            display: table-footer-group;
        }

        tr {
            page-break-inside: avoid;
        }

        table.data-table th,
        table.data-table td {
            border: 1px solid #000;
            padding: 2px 3px;
            vertical-align: middle;
        }

        table.data-table th {
            text-align: center;
            font-weight: bold;
            background: #fff;
            font-size: 9px;
            white-space: nowrap;
            border-bottom: 1px solid #000;
        }

        table.data-table th.day-header {
            font-size: 8px;
            padding: 1px 0;
        }

        table.data-table td {
            text-align: center;
        }

        table.data-table tbody tr.data-row td {
            border-top: 0 !important;
            border-bottom: 0 !important;
            border-left: 1px solid #000 !important;
            border-right: 1px solid #000 !important;
        }

        .row-odd td {
            background: #c9d1df;
        }

        .row-even td {
            background: #eef2f8;
        }

        table.data-table td.supplier {
            text-align: left;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .day-cell {
            font-family: "Calibri", "Courier New", monospace;
            font-size: 8.5px;
            padding: 2px 0 !important;
            white-space: nowrap;
        }

        .total-cell {
            font-weight: bold;
        }

        .totals-row td {
            border-top: 1px solid #000 !important;
            font-weight: bold;
        }

        .empty-state-row td {
            background: #c9d1df !important;
            text-align: center;
            font-weight: bold;
            font-style: italic;
            padding: 4px 0;
        }
    </style>
</head>

<body>
    @php
        $data = is_array($reportData ?? null) ? $reportData : [];
        $dateColumns = is_array($data['date_columns'] ?? null) ? $data['date_columns'] : [];
        $monthGroups = is_array($data['month_groups'] ?? null) ? $data['month_groups'] : [];
        $rows = is_array($data['rows'] ?? null) ? $data['rows'] : [];
        $totals = is_array($data['totals'] ?? null) ? $data['totals'] : [];
        $totalsByDate = is_array($totals['by_date'] ?? null) ? $totals['by_date'] : [];
        $grandTotal = (float) ($totals['grand_total'] ?? 0.0);

        $start = \Carbon\Carbon::parse((string) ($startDate ?? ''))->locale('id')->translatedFormat('d-M-y');
        $end = \Carbon\Carbon::parse((string) ($endDate ?? ''))->locale('id')->translatedFormat('d-M-y');

        $fmtTon = static fn(float $value): string => abs($value) < 0.0000001
            ? ''
            : number_format($value, 2, '.', '');

        $dateCount = count($dateColumns);
        $noWidth = 2.5;
        $supplierWidth = $dateCount >= 8 ? 12.0 : 22.0;
        $poWidth = 4.0;
        $sisaWidth = 4.0;
        $totalWidth = 4.5;
        $statWidth = 3.0;
        $dateWidth = $dateCount > 0
            ? (100.0 - $noWidth - $supplierWidth - $poWidth - $sisaWidth - $totalWidth - ($statWidth * 3)) / $dateCount
            : 0.0;
    @endphp

    <h1 class="report-title">Laporan Pembelian ST Time Line Harian (Ton)</h1>
    <p class="report-subtitle">Periode {{ $start }} s/d {{ $end }}</p>

    <table class="data-table">
        <colgroup>
            <col style="width: {{ $noWidth }}%;">
            <col style="width: {{ $supplierWidth }}%;">
            <col style="width: {{ $poWidth }}%;">
            <col style="width: {{ $sisaWidth }}%;">
            @foreach ($dateColumns as $column)
                <col style="width: {{ number_format($dateWidth, 4, '.', '') }}%;">
            @endforeach
            <col style="width: {{ $totalWidth }}%;">
            <col style="width: {{ $statWidth }}%;">
            <col style="width: {{ $statWidth }}%;">
            <col style="width: {{ $statWidth }}%;">
        </colgroup>
        <thead>
            <tr>
                <th rowspan="2" style="width: {{ $noWidth }}%;">No</th>
                <th rowspan="2" style="width: {{ $supplierWidth }}%;">Supplier</th>
                <th rowspan="2" style="width: {{ $poWidth }}%;">PO</th>
                <th rowspan="2" style="width: {{ $sisaWidth }}%;">Sisa</th>
                @foreach ($monthGroups as $group)
                    <th colspan="{{ $group['count'] }}"
                        style="width: {{ number_format($dateWidth * (int) $group['count'], 4, '.', '') }}%;">
                        {{ $group['label'] }}
                    </th>
                @endforeach
                <th rowspan="2" style="width: {{ $totalWidth }}%;">Total</th>
                <th rowspan="2" style="width: {{ $statWidth }}%;">Min</th>
                <th rowspan="2" style="width: {{ $statWidth }}%;">Max</th>
                <th rowspan="2" style="width: {{ $statWidth }}%;">Avg</th>
            </tr>
            <tr>
                @foreach ($dateColumns as $column)
                    <th class="day-header" style="width: {{ number_format($dateWidth, 4, '.', '') }}%;">
                        {{ $column['day'] !== '' ? $column['day'] : $column['key'] }}
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                @php
                    $values = is_array($row['values'] ?? null) ? $row['values'] : [];
                @endphp
                <tr class="data-row {{ $loop->odd ? 'row-odd' : 'row-even' }}">
                    <td>{{ $loop->iteration }}</td>
                    <td class="supplier">{{ $row['supplier'] ?? '-' }}</td>
                    <td class="day-cell">{{ $fmtTon((float) ($row['po'] ?? 0.0)) }}</td>
                    <td class="day-cell">{{ $fmtTon((float) ($row['sisa'] ?? 0.0)) }}</td>
                    @foreach ($dateColumns as $column)
                        <td class="day-cell">{{ $fmtTon((float) ($values[$column['key']] ?? 0.0)) }}</td>
                    @endforeach
                    <td class="day-cell total-cell">{{ $fmtTon((float) ($row['total_ton'] ?? 0.0)) }}</td>
                    <td class="day-cell">{{ $fmtTon((float) ($row['min_ton'] ?? 0.0)) }}</td>
                    <td class="day-cell">{{ $fmtTon((float) ($row['max_ton'] ?? 0.0)) }}</td>
                    <td class="day-cell">{{ $fmtTon((float) ($row['avg_ton'] ?? 0.0)) }}</td>
                </tr>
            @empty
                <tr class="empty-state-row">
                    <td colspan="{{ 8 + $dateCount }}">Tidak ada data.</td>
                </tr>
            @endforelse

            @if ($rows !== [])
                <tr class="totals-row">
                    <td colspan="2">Grand Total</td>
                    <td class="day-cell">{{ $fmtTon((float) ($totals['po'] ?? 0.0)) }}</td>
                    <td class="day-cell">{{ $fmtTon((float) ($totals['sisa'] ?? 0.0)) }}</td>
                    @foreach ($dateColumns as $column)
                        <td class="day-cell">{{ $fmtTon((float) ($totalsByDate[$column['key']] ?? 0.0)) }}</td>
                    @endforeach
                    <td class="day-cell">{{ $fmtTon($grandTotal) }}</td>
                    <td class="day-cell">{{ $fmtTon((float) ($totals['min_ton'] ?? 0.0)) }}</td>
                    <td class="day-cell">{{ $fmtTon((float) ($totals['max_ton'] ?? 0.0)) }}</td>
                    <td class="day-cell">{{ $fmtTon((float) ($totals['avg_ton'] ?? 0.0)) }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    @include('reports.partials.pdf-footer-table')
</body>

</html>