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
            margin: 2px 0 20px 0;
            font-size: 12px;
            color: #636466;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            page-break-inside: auto;
            border-spacing: 0;
            border: 1px solid #000;
        }

        .data-table tr {
            page-break-inside: avoid;
        }

        .category-block {
            page-break-inside: avoid;
        }

        .data-table th,
        .data-table td {
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            padding: 1px 3px;
            vertical-align: middle;
            word-wrap: break-word;
        }

        .data-table th {
            font-weight: bold;
            font-size: 9px;
            text-align: center;
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
        }

        .data-table td {
            font-size: 9px;
        }

        .center {
            text-align: center;
        }

        .number {
            text-align: right;
        }

        .nowrap {
            white-space: nowrap;
        }

        .row-odd td {
            background: #c9d1df;
        }

        .row-even td {
            background: #eef2f8;
        }

        .section-header td {
            font-weight: bold;
            font-style: italic;
            color: #9c111d;
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            padding: 4px 3px;
        }

        .subtotal-row td,
        .grand-total-row td {
            font-weight: bold;
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            padding: 3px;
        }

        .empty-row td {
            text-align: center;
            font-style: italic;
            font-weight: bold;
            color: #9c111d;
            background: #c9d1df;
            font-size: 10px;
            padding: 8px 4px;
        }

        .col-no {
            width: 4%;
        }

        .col-kode {
            width: 9%;
        }

        .col-nama {
            width: 23%;
        }

        .col-tgl {
            width: 8%;
        }

        .col-umur {
            width: 5%;
        }

        .col-biaya {
            width: 13%;
        }

        .col-akum {
            width: 14%;
        }

        .col-penyusutan {
            width: 11%;
        }

        .col-nilai {
            width: 13%;
        }
    </style>
</head>

<body>
    @php
        /*
        |----------------------------------------------------------------------
        | Laporan Daftar Penyusutan Aktiva Tetap
        |----------------------------------------------------------------------
        |
        | Satu baris per kategori aset berisi detail aset, dilanjutkan sub total
        | kategori dan grand total. Sumber data: reportData['grouped_rows'] dan
        | reportData['category_subtotals'] / reportData['grand_totals'].
        |
        | Filter referensi:
        | - Hanya tampilkan WHERE Acquisition Cost > 0
        | - Kategori 'MESIN & PERLATAN PABRIK' disaring
        | - Kode Asset yang diawali KP-004, MS-1360, MSP-141, TN-1010 disaring
        |----------------------------------------------------------------------
        */

        $groupedRows = $reportData['grouped_rows'] ?? [];
        $categorySubtotals = $reportData['category_subtotals'] ?? [];
        $grandTotals = $reportData['grand_totals'] ?? [];

        $generatedAtText = \Carbon\Carbon::parse($generatedAt ?? now())
            ->locale('id')->translatedFormat('d-M-y H:i');
        $generatedByName = trim((string) ($reportData['printed_by'] ?? ''));

        $headerCompany = trim((string) ($company ?? $reportData['company'] ?? ''));
        $headerTitle = trim((string) ($title ?? $reportData['title'] ?? $fallbackTitle ?? ''));
        $headerSubtitle = trim((string) ($reportData['period_label'] ?? ($reportData['period']['label'] ?? '')));

        if (!function_exists('fmtAmount_penyusutan_aktiva')) {
            function fmtAmount_penyusutan_aktiva($value)
            {
                $v = (float) $value;
                if ($v == 0.0) {
                    return '-';
                }
                if ($v < 0) {
                    return '- ' . number_format(abs($v), 2, ',', '.');
                }
                return number_format($v, 2, ',', '.');
            }
        }
    @endphp

    <h1 class="report-companyTitle">{{ $headerCompany }}</h1>
    <h1 class="report-title">{{ $headerTitle }}</h1>
    <p class="report-subtitle">{{ $headerSubtitle }}</p>

    @if (count($groupedRows) > 0)
        <table class="data-table">
            <thead>
                <tr>
                    <th class="col-no">No</th>
                    <th class="col-kode">Kode Asset</th>
                    <th class="col-nama">Nama Asset</th>
                    <th class="col-tgl">Tgl Perolehan</th>
                    <th class="col-umur">Umur (Bln)</th>
                    <th class="col-biaya">Biaya Akuisisi</th>
                    <th class="col-akum">Akumulasi Penyusutan</th>
                    <th class="col-penyusutan">Penyusutan</th>
                    <th class="col-nilai">Nilai Akhir</th>
                </tr>
            </thead>
        </table>

        @php $globalRowNumber = 0; @endphp
        @foreach ($groupedRows as $categoryName => $rows)
            @php
                $sub = $categorySubtotals[$categoryName] ?? [];
            @endphp
            <div class="category-block">
                <table class="data-table">
                    <tbody>
                        <tr class="section-header">
                            <td colspan="9">{{ $categoryName }}</td>
                        </tr>

                        @forelse ($rows as $row)
                            @php $globalRowNumber++; @endphp
                            <tr class="{{ $globalRowNumber % 2 === 0 ? 'row-even' : 'row-odd' }}">
                                <td class="col-no center">{{ $globalRowNumber }}</td>
                                <td class="col-kode">{{ $row['Asset Code'] ?? '' }}</td>
                                <td class="col-nama">{{ $row['Asset Name'] ?? '' }}</td>
                                <td class="col-tgl center nowrap">{{ $row['Acquisition Date'] ?? '-' }}</td>
                                <td class="col-umur center">{{ $row['Age (Months)'] ?? 0 }}</td>
                                <td class="col-biaya number nowrap">{{ fmtAmount_penyusutan_aktiva($row['Acquisition Cost'] ?? 0) }}</td>
                                <td class="col-akum number nowrap">{{ fmtAmount_penyusutan_aktiva($row['Accum Depreciation'] ?? 0) }}</td>
                                <td class="col-penyusutan number nowrap">{{ fmtAmount_penyusutan_aktiva($row['Depreciation'] ?? 0) }}</td>
                                <td class="col-nilai number nowrap">{{ fmtAmount_penyusutan_aktiva($row['Ending Value'] ?? 0) }}</td>
                            </tr>
                        @empty
                            <tr class="empty-row">
                                <td colspan="9">Tidak ada data.</td>
                            </tr>
                        @endforelse

                        <tr class="subtotal-row">
                            <td colspan="5" class="center">Sub Total</td>
                            <td class="col-biaya number nowrap">{{ fmtAmount_penyusutan_aktiva($sub['acquisition_cost'] ?? 0) }}</td>
                            <td class="col-akum number nowrap">{{ fmtAmount_penyusutan_aktiva($sub['accum_depreciation'] ?? 0) }}</td>
                            <td class="col-penyusutan number nowrap">{{ fmtAmount_penyusutan_aktiva($sub['depreciation'] ?? 0) }}</td>
                            <td class="col-nilai number nowrap">{{ fmtAmount_penyusutan_aktiva($sub['ending_value'] ?? 0) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        @endforeach

        @php
            $gtAcq = (float) ($grandTotals['acquisition_cost'] ?? 0);
            $gtAccum = (float) ($grandTotals['accum_depreciation'] ?? 0);
            $gtDep = (float) ($grandTotals['depreciation'] ?? 0);
            $gtEnd = (float) ($grandTotals['ending_value'] ?? 0);
        @endphp
        <table class="data-table">
            <tbody>
                <tr class="grand-total-row">
                    <td colspan="5" class="center">Grand Total</td>
                    <td class="col-biaya number nowrap">{{ fmtAmount_penyusutan_aktiva($gtAcq) }}</td>
                    <td class="col-akum number nowrap">{{ fmtAmount_penyusutan_aktiva($gtAccum) }}</td>
                    <td class="col-penyusutan number nowrap">{{ fmtAmount_penyusutan_aktiva($gtDep) }}</td>
                    <td class="col-nilai number nowrap">{{ fmtAmount_penyusutan_aktiva($gtEnd) }}</td>
                </tr>
            </tbody>
        </table>
    @else
        <table class="data-table">
            <tbody>
                <tr class="empty-row">
                    <td colspan="9">Tidak ada data.</td>
                </tr>
            </tbody>
        </table>
    @endif

    @include('ascends.shared.partials.report-footer')
</body>

</html>
