<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif:ital,wght@0,100..900;1,100..900&display=swap"
        rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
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

        .report-companyTitle {
            text-align: center;
            margin: 0 0 4px 0;
            font-size: 18px;
            font-weight: bold;
        }

        .report-title {
            text-align: center;
            margin: 0;
            font-size: 16px;
            font-weight: bold;
        }

        .report-subtitle {
            text-align: center;
            margin: 2px 0 16px 0;
            font-size: 12px;
            color: #636466;
        }

        .summary {
            margin: 0 0 10px 0;
            font-size: 10px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: 1px solid #000;
            margin-bottom: 8px;
        }

        .data-table th,
        .data-table td {
            border: 1px solid #000;
            padding: 2px 4px;
            vertical-align: top;
            word-wrap: break-word;
        }

        .data-table th {
            font-weight: bold;
            text-align: center;
            font-size: 9px;
            background: #fff;
        }

        .field-name {
            font-weight: bold;
            width: 22%;
        }

        .row-odd td {
            background: #c9d1df;
        }

        .row-even td {
            background: #eef2f8;
        }

        thead {
            display: table-header-group;
        }

        tr {
            page-break-inside: avoid;
        }
    </style>
</head>

<body>
    @php
        $headers = is_array($reportData['headers'] ?? null) ? $reportData['headers'] : [];
        $rows = is_array($reportData['rows'] ?? null) ? $reportData['rows'] : [];
        $sampleRows = array_slice($rows, 0, 5);
        $headerCompany = trim((string) ($company ?? $reportData['company'] ?? ''));
        $periodLabel = trim((string) ($reportData['period_label'] ?? ''));
        $generatedByName = trim((string) ($reportData['printed_by'] ?? ''));
    @endphp

    @if ($headerCompany !== '')
        <h1 class="report-companyTitle">{{ $headerCompany }}</h1>
    @endif
    <h1 class="report-title">Laporan Pelunasan COD</h1>
    @if ($periodLabel !== '')
        <p class="report-subtitle">{{ $periodLabel }}</p>
    @else
        <p class="report-subtitle">Preview data XML</p>
    @endif

    <p class="summary">
        Sumber: {{ $reportData['source_file'] ?? '-' }} |
        Jumlah baris: {{ count($rows) }} |
        Jumlah field: {{ count($headers) }}
    </p>

    <table class="data-table">
        <thead>
            <tr>
                <th>Field</th>
                @foreach ($sampleRows as $index => $row)
                    <th>Baris {{ $index + 1 }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($headers as $header)
                <tr class="{{ $loop->odd ? 'row-odd' : 'row-even' }}">
                    <td class="field-name">{{ $header }}</td>
                    @foreach ($sampleRows as $row)
                        <td>{{ $row[$header] ?? '' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 1 + count($sampleRows) }}">Tidak ada data.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @include('ascends.shared.partials.report-footer')
</body>

</html>
