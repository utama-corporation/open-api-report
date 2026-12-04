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
            margin: 14mm 8mm 14mm 8mm;
            footer: html_reportFooter;
        }

        body {
            margin: 0;
            font-family: "Noto Serif", serif;
            font-size: 9px;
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
        }

        thead {
            display: table-header-group;
        }

        tr {
            page-break-inside: avoid;
        }

        .data-table th,
        .data-table td {
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            padding: 1.5px 2px;
            vertical-align: middle;
        }

        .data-table th {
            font-weight: bold;
            font-size: 9px;
            text-align: center;
        }

        .header-group th {
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
        }

        .header-final th {
            border-bottom: 1px solid #000;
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

        .category-header td {
            text-align: left;
            font-weight: bold;
            font-size: 9px;
            padding: 3px 4px;
            border-top: 1px solid #000;
        }

        .family-header td {
            text-align: left;
            font-weight: bold;
            font-size: 9px;
            padding: 3px 4px 2px 10px;
        }

        .subtotal-row td,
        .category-subtotal td {
            font-weight: bold;
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            font-size: 9px;
        }

        .grand-total td {
            font-weight: bold;
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            font-size: 9px;
        }

        .empty-row td {
            text-align: center;
            font-style: italic;
            background: #c9d1df;
            font-weight: bold;
            color: #9c111d;
            font-size: 9px;
            padding: 5px 4px;
        }
    </style>
</head>

<body>
    @php
        $categories = $reportData['categories'] ?? [];
        $grandTotals = $reportData['grand_totals'] ?? [];
        $generatedAtText = \Carbon\Carbon::parse($generatedAt ?? now())
            ->locale('id')->translatedFormat('d-M-y H:i');
        $generatedByName = trim((string) ($reportData['printed_by'] ?? ''));
        $headerCompany = trim((string) ($company ?? $reportData['company'] ?? ''));
        $headerTitle = trim((string) ($title ?? $reportData['title'] ?? ''));
        $headerSubtitle = trim((string) ($reportData['period_label'] ?? ''));
        $svc = \App\Services\Ascends\Shared\InventoryAnalysis\AktifitasStockUcReportService::class;

        if (! function_exists('fmtQty_aktifitas_stock_uc')) {
            function fmtQty_aktifitas_stock_uc($value)
            {
                $v = (float) $value;
                if (abs($v) < 0.0000001) {
                    return '-';
                }
                if ($v < 0) {
                    return '(' . rtrim(rtrim(number_format(abs($v), 4, '.', ','), '0'), '.') . ')';
                }
                return rtrim(rtrim(number_format($v, 4, '.', ','), '0'), '.');
            }
        }

        if (! function_exists('fmtValue_aktifitas_stock_uc')) {
            function fmtValue_aktifitas_stock_uc($value)
            {
                $v = (float) $value;
                if (abs($v) < 0.0000001) {
                    return '-';
                }
                if ($v < 0) {
                    return '(' . number_format(abs($v), 0, '.', ',') . ')';
                }
                return number_format($v, 0, '.', ',');
            }
        }

        if (! function_exists('fmtHpp_aktifitas_stock_uc')) {
            function fmtHpp_aktifitas_stock_uc($value)
            {
                return number_format((float) $value, 0, '.', ',');
            }
        }
    @endphp

    <h1 class="report-companyTitle">{{ $headerCompany }}</h1>
    <h1 class="report-title">{{ $headerTitle }}</h1>
    <p class="report-subtitle">{{ $headerSubtitle }}</p>

    @if (count($categories) > 0)
        <table class="data-table">
            <thead>
                <tr class="header-group">
                    <th rowspan="2" style="width: 22%">Nama Barang</th>
                    <th colspan="2">Saldo Awal</th>
                    <th colspan="2">Masuk (Debet)</th>
                    <th colspan="2">Keluar (Credit)</th>
                    <th colspan="2">Saldo Akhir</th>
                    <th rowspan="2" style="width: 6%">HPP</th>
                </tr>
                <tr class="header-final">
                    <th style="width: 7%">Qty</th>
                    <th style="width: 11%">Value</th>
                    <th style="width: 7%">Qty</th>
                    <th style="width: 11%">Value</th>
                    <th style="width: 7%">Qty</th>
                    <th style="width: 11%">Value</th>
                    <th style="width: 7%">Qty</th>
                    <th style="width: 11%">Value</th>
                </tr>
            </thead>
            <tbody>
                @php $globalRowNumber = 0; @endphp
                @foreach ($categories as $category)
                    <tr class="category-header">
                        <td colspan="10">{{ $category['category'] }}</td>
                    </tr>

                    @if ($category['is_summary'] ?? false)
                        @php $ct = $category['totals']; @endphp
                        <tr class="category-subtotal">
                            <td>Total {{ $category['category'] }}</td>
                            <td class="number nowrap">{{ fmtQty_aktifitas_stock_uc($ct['beginning'] ?? 0) }}</td>
                            <td class="number nowrap">{{ fmtValue_aktifitas_stock_uc($ct['beginning_value'] ?? 0) }}</td>
                            <td class="number nowrap">{{ fmtQty_aktifitas_stock_uc($ct['masuk_qty'] ?? 0) }}</td>
                            <td class="number nowrap">{{ fmtValue_aktifitas_stock_uc($ct['masuk_value'] ?? 0) }}</td>
                            <td class="number nowrap">{{ fmtQty_aktifitas_stock_uc($ct['keluar_qty'] ?? 0) }}</td>
                            <td class="number nowrap">{{ fmtValue_aktifitas_stock_uc($ct['keluar_value'] ?? 0) }}</td>
                            <td class="number nowrap">{{ fmtQty_aktifitas_stock_uc($ct['ending'] ?? 0) }}</td>
                            <td class="number nowrap">{{ fmtValue_aktifitas_stock_uc($ct['ending_value'] ?? 0) }}</td>
                            <td></td>
                        </tr>
                    @else
                        @foreach ($category['families'] as $family)
                            <tr class="family-header">
                                <td colspan="10">{{ $family['family_name'] }}</td>
                            </tr>

                            @forelse ($family['items'] as $item)
                                @php
                                    $globalRowNumber++;
                                    $itemHpp = $svc::computeItemHpp(
                                        (float) ($item['ending'] ?? 0),
                                        (float) ($item['ending_value'] ?? 0),
                                    );
                                @endphp
                                <tr class="{{ $globalRowNumber % 2 === 0 ? 'row-even' : 'row-odd' }}">
                                    <td>{{ $item['item_name'] ?? '' }}</td>
                                    <td class="number nowrap">{{ fmtQty_aktifitas_stock_uc($item['beginning'] ?? 0) }}</td>
                                    <td class="number nowrap">{{ fmtValue_aktifitas_stock_uc($item['beginning_value'] ?? 0) }}</td>
                                    <td class="number nowrap">{{ fmtQty_aktifitas_stock_uc($item['masuk_qty'] ?? 0) }}</td>
                                    <td class="number nowrap">{{ fmtValue_aktifitas_stock_uc($item['masuk_value'] ?? 0) }}</td>
                                    <td class="number nowrap">{{ fmtQty_aktifitas_stock_uc($item['keluar_qty'] ?? 0) }}</td>
                                    <td class="number nowrap">{{ fmtValue_aktifitas_stock_uc($item['keluar_value'] ?? 0) }}</td>
                                    <td class="number nowrap">{{ fmtQty_aktifitas_stock_uc($item['ending'] ?? 0) }}</td>
                                    <td class="number nowrap">{{ fmtValue_aktifitas_stock_uc($item['ending_value'] ?? 0) }}</td>
                                    <td class="number nowrap">{{ fmtHpp_aktifitas_stock_uc($itemHpp) }}</td>
                                </tr>
                            @empty
                                <tr class="empty-row">
                                    <td colspan="10">Tidak ada item.</td>
                                </tr>
                            @endforelse

                            @php $ft = $family['totals']; @endphp
                            <tr class="subtotal-row">
                                <td>Total {{ $family['family_name'] }}</td>
                                <td class="number nowrap">{{ fmtQty_aktifitas_stock_uc($ft['beginning'] ?? 0) }}</td>
                                <td class="number nowrap">{{ fmtValue_aktifitas_stock_uc($ft['beginning_value'] ?? 0) }}</td>
                                <td class="number nowrap">{{ fmtQty_aktifitas_stock_uc($ft['masuk_qty'] ?? 0) }}</td>
                                <td class="number nowrap">{{ fmtValue_aktifitas_stock_uc($ft['masuk_value'] ?? 0) }}</td>
                                <td class="number nowrap">{{ fmtQty_aktifitas_stock_uc($ft['keluar_qty'] ?? 0) }}</td>
                                <td class="number nowrap">{{ fmtValue_aktifitas_stock_uc($ft['keluar_value'] ?? 0) }}</td>
                                <td class="number nowrap">{{ fmtQty_aktifitas_stock_uc($ft['ending'] ?? 0) }}</td>
                                <td class="number nowrap">{{ fmtValue_aktifitas_stock_uc($ft['ending_value'] ?? 0) }}</td>
                                <td></td>
                            </tr>
                        @endforeach

                        @php $ct = $category['totals']; @endphp
                        <tr class="category-subtotal">
                            <td>Total {{ $category['category'] }}</td>
                            <td class="number nowrap">{{ fmtQty_aktifitas_stock_uc($ct['beginning'] ?? 0) }}</td>
                            <td class="number nowrap">{{ fmtValue_aktifitas_stock_uc($ct['beginning_value'] ?? 0) }}</td>
                            <td class="number nowrap">{{ fmtQty_aktifitas_stock_uc($ct['masuk_qty'] ?? 0) }}</td>
                            <td class="number nowrap">{{ fmtValue_aktifitas_stock_uc($ct['masuk_value'] ?? 0) }}</td>
                            <td class="number nowrap">{{ fmtQty_aktifitas_stock_uc($ct['keluar_qty'] ?? 0) }}</td>
                            <td class="number nowrap">{{ fmtValue_aktifitas_stock_uc($ct['keluar_value'] ?? 0) }}</td>
                            <td class="number nowrap">{{ fmtQty_aktifitas_stock_uc($ct['ending'] ?? 0) }}</td>
                            <td class="number nowrap">{{ fmtValue_aktifitas_stock_uc($ct['ending_value'] ?? 0) }}</td>
                            <td></td>
                        </tr>
                    @endif
                @endforeach

                <tr class="grand-total">
                    <td>Total Seluruhnya</td>
                    <td class="number nowrap">{{ fmtQty_aktifitas_stock_uc($grandTotals['beginning'] ?? 0) }}</td>
                    <td class="number nowrap">{{ fmtValue_aktifitas_stock_uc($grandTotals['beginning_value'] ?? 0) }}</td>
                    <td class="number nowrap">{{ fmtQty_aktifitas_stock_uc($grandTotals['masuk_qty'] ?? 0) }}</td>
                    <td class="number nowrap">{{ fmtValue_aktifitas_stock_uc($grandTotals['masuk_value'] ?? 0) }}</td>
                    <td class="number nowrap">{{ fmtQty_aktifitas_stock_uc($grandTotals['keluar_qty'] ?? 0) }}</td>
                    <td class="number nowrap">{{ fmtValue_aktifitas_stock_uc($grandTotals['keluar_value'] ?? 0) }}</td>
                    <td class="number nowrap">{{ fmtQty_aktifitas_stock_uc($grandTotals['ending'] ?? 0) }}</td>
                    <td class="number nowrap">{{ fmtValue_aktifitas_stock_uc($grandTotals['ending_value'] ?? 0) }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    @else
        <table class="data-table">
            <tbody>
                <tr class="empty-row">
                    <td colspan="10">Tidak ada data.</td>
                </tr>
            </tbody>
        </table>
    @endif

    @include('ascends.shared.partials.report-footer')
</body>

</html>
