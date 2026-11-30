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
        }

        .data-table th,
        .data-table td {
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            padding: 1px 2px;
            vertical-align: top;
            word-wrap: break-word;
        }

        .data-table th {
            font-weight: bold;
            font-size: 10px;
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            text-align: center;
            vertical-align: middle;
            padding: 2px 2px;
        }

        .data-table td {
            font-size: 10px;
            border-top: none;
            border-bottom: none;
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

        .number-negative {
            color: #9c111d;
        }

        .row-odd td {
            background: #c9d1df;
        }

        .row-even td {
            background: #eef2f8;
        }

        .grand-total-row td {
            font-weight: bold;
            font-size: 10px;
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            padding: 2px 2px;
        }

        .empty-row td {
            text-align: center;
            font-style: italic;
            background: #c9d1df;
            font-weight: bold;
            color: #000;
            font-size: 11px;
            padding: 8px 4px;
            border-bottom: 1px solid #000;
        }
    </style>
</head>

<body>
    @php
        $items = $reportData['items'] ?? [];
        $grandTotals = $reportData['grand_totals'] ?? [];
        $headerCompany = trim((string) ($company ?? ($reportData['company'] ?? '')));
        $headerTitle = 'Laporan Umur Konsinyasi';
        $headerSubtitle = trim((string) ($reportData['period_label'] ?? ''));
        $generatedByName = trim((string) ($reportData['printed_by'] ?? ''));

        if (!function_exists('fmtAmount_consignment_aging')) {
            function fmtAmount_consignment_aging($value)
            {
                $v = (float) $value;
                if ($v < 0) {
                    return 'Rp. ' . '(' . number_format(abs($v), 2, '.', ',') . ')';
                }
                if ($v == 0.0) {
                    return '-';
                }
                return 'Rp. ' . number_format($v, 2, '.', ',');
            }
        }
    @endphp

    <h1 class="report-companyTitle">{{ $headerCompany }}</h1>
    <h1 class="report-title">{{ $headerTitle }}</h1>
    <p class="report-subtitle">{{ $headerSubtitle }}</p>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 17%;">Nama Customer</th>
                <th style="width: 23%;">Nama Barang</th>
                <th style="width: 13%;">No. Invoice</th>
                <th style="width: 8%;">Tanggal</th>
                <th style="width: 5%;">Qty</th>
                <th style="width: 7%;">Usia (Hari)</th>
                <th style="width: 13%;">Unit COG</th>
                <th style="width: 14%;">Sub Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $idx => $item)
                <tr class="{{ $idx % 2 === 0 ? 'row-odd' : 'row-even' }}">
                    <td>{{ $item['customer_name'] ?? '' }}</td>
                    <td>{{ $item['item_name'] ?? '' }}</td>
                    <td class="center nowrap">{{ $item['invoice_no'] ?? '' }}</td>
                    <td class="center nowrap">{{ $item['mutation_date_label'] ?? '' }}</td>
                    <td class="center nowrap">{{ $item['qty'] ?? 0 }}</td>
                    <td class="center nowrap">{{ $item['age_days'] ?? '' }}</td>
                    <td class="number nowrap">{{ fmtAmount_consignment_aging($item['unit_cog'] ?? 0) }}</td>
                    <td class="number nowrap {{ ($item['total_cog'] ?? 0) < 0 ? 'number-negative' : '' }}">
                        {{ fmtAmount_consignment_aging($item['total_cog'] ?? 0) }}
                    </td>
                </tr>
            @empty
                <tr class="empty-row">
                    <td colspan="8">Tidak ada data.</td>
                </tr>
            @endforelse

            @if (count($items) > 0)
                <tr class="grand-total-row">
                    <td colspan="4" class="center">Grand Total</td>
                    <td class="center nowrap">{{ $grandTotals['qty'] ?? 0 }}</td>
                    <td class="center nowrap">{{ $grandTotals['age_days'] ?? 0 }}</td>
                    <td colspan="2"
                        class="center nowrap {{ ($grandTotals['total_cog'] ?? 0) < 0 ? 'number-negative' : '' }}">
                        {{ fmtAmount_consignment_aging($grandTotals['total_cog'] ?? 0) }}
                    </td>
                </tr>
            @endif
        </tbody>
    </table>

    @include('ascends.shared.partials.report-footer')
</body>

</html>
