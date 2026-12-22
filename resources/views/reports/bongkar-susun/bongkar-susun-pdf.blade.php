<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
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
            line-height: 1.2;
            color: #000;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border-spacing: 0;
        }

        .page-block {
            page-break-after: always;
        }

        .page-block.last-page {
            page-break-after: auto;
        }

        .report-title {
            margin: 0;
            text-align: center;
            font-size: 16px;
            font-weight: bold;
        }

        .report-subtitle {
            margin: 2px 0 14px 0;
            text-align: center;
            font-size: 12px;
            color: #636466;
        }

        .process-label {
            margin: 6px 0 0 0;
            font-size: 12px;
            font-weight: bold;
            line-height: 1.1;
        }

        .section-title-grid {
            margin: 0 0 2px 0;
        }

        .section-title-grid td {
            border: 0;
            text-align: center;
            font-size: 11px;
            font-weight: bold;
            padding: 0 0 2px 0;
        }

        .split-grid td {
            border: 0;
            padding: 0;
            vertical-align: top;
        }

        .split-grid .left-pane {
            width: 50%;
            padding-right: 8px;
        }

        .split-grid .right-pane {
            width: 50%;
            padding-left: 8px;
        }

        .detail-table {
            border: 1px solid #000;
            table-layout: fixed;
            font-size: 10px;
        }

        .detail-table th,
        .detail-table td {
            border: 1px solid #000;
            padding: 3px 4px;
            font-size: 10px;
        }

        .detail-table thead th {
            text-align: center;
            font-weight: bold;
            line-height: 1.1;
        }

        .detail-table tbody td {
            border-top: 0;
            border-bottom: 0;
            vertical-align: middle;
        }

        .detail-table tbody tr:nth-child(odd) td {
            background: #eef2f8;
        }

        .detail-table tbody tr:nth-child(even) td {
            background: #cfd8e6;
        }

        .detail-table tfoot td {
            font-weight: bold;
            font-size: 10px;
        }

        .center {
            text-align: center;
        }

        .number {
            text-align: right;
            white-space: nowrap;
            font-family: "Calibri", "DejaVu Sans", sans-serif;
        }

        .total-label {
            text-align: center;
        }

        .rendemen-line {
            margin: 6px 0 0 0;
            font-size: 11px;
        }
    </style>
</head>

<body>
    @php
        $report = is_array($report ?? null) ? $report : [];
        $meta = is_array($report['meta'] ?? null) ? $report['meta'] : [];
        $processList = is_array($report['processes'] ?? null) ? $report['processes'] : [];

        $fmtInt = static fn($value): string => $value === null ? '' : number_format((float) $value, 0, '.', ',');
        $fmt4 = static fn($value): string => $value === null ? '' : number_format((float) $value, 4, '.', '');
        $fmtPercent = static fn($value): string => $value === null
            ? '-'
            : number_format((float) $value, 2, '.', '') . '%';

        $emptyTotals = ['count' => 0, 'jmlh_batang' => 0, 'kubik' => 0.0];

        // Tinggi layout berurutan (mm): header halaman, overhead tiap pasangan tabel,
        // tinggi baris, baris rendemen, dan jarak antar proses.
        $pageHeightMm = 176;
        $pageHeaderHeightMm = 15;
        $pairOverheadMm = 19;
        $rowHeightMm = 5.0;
        $rendemenHeightMm = 6.2;
        $sectionGapMm = 3;

        $blocks = [];
        foreach ($processList as $process) {
            if (!is_array($process)) {
                continue;
            }

            $inputTotals = is_array($process['input_totals'] ?? null) ? $process['input_totals'] : $emptyTotals;
            $outputTotals = is_array($process['output_totals'] ?? null) ? $process['output_totals'] : $emptyTotals;

            $isSawntimber = ($process['code'] ?? '') === 'ST';
            $rendemenOutputBasis = $isSawntimber ? $outputTotals['ton'] ?? 0 : $outputTotals['kubik'] ?? 0;
            $rendemenInputBasis = $isSawntimber ? $inputTotals['ton'] ?? 0 : $inputTotals['kubik'] ?? 0;

            $blocks[] = [
                'code' => (string) ($process['code'] ?? ''),
                'name' => (string) ($process['name'] ?? ''),
                'left_rows' => is_array($process['input_rows'] ?? null) ? array_values($process['input_rows']) : [],
                'right_rows' => is_array($process['output_rows'] ?? null) ? array_values($process['output_rows']) : [],
                'left_totals' => $inputTotals,
                'right_totals' => $outputTotals,
                'show_ton' => $isSawntimber,
                'rendemen' => [
                    'label' => 'Rendemen',
                    'numerator' => $fmt4($rendemenOutputBasis) . ' + 0.0000',
                    'denominator' => $fmt4($rendemenInputBasis),
                    'percent' => $fmtPercent($process['rendemen'] ?? null),
                ],
            ];
        }

        $pages = [];
        $currentPage = ['blocks' => []];
        $usedHeightMm = $pageHeaderHeightMm;

        $flushPage = static function () use (&$pages, &$currentPage, &$usedHeightMm, $pageHeaderHeightMm): void {
            if ($currentPage['blocks'] !== []) {
                $pages[] = $currentPage;
            }
            $currentPage = ['blocks' => []];
            $usedHeightMm = $pageHeaderHeightMm;
        };

        $tableWidthMm = 136.4;
        $estimateLines = static function (string $text, int $maxChars): int {
            $text = trim($text);
            if ($text === '') {
                return 1;
            }

            $words = preg_split('/\s+/u', $text) ?: [];
            $lines = 1;
            $current = 0;

            foreach ($words as $word) {
                $length = function_exists('mb_strlen') ? mb_strlen($word) : strlen($word);

                if ($length > $maxChars) {
                    $extraLines = (int) ceil($length / $maxChars);
                    if ($current > 0) {
                        $lines++;
                        $current = 0;
                    }
                    $lines += $extraLines - 1;
                    $current = $length - ($extraLines - 1) * $maxChars;

                    continue;
                }

                if ($current === 0) {
                    $current = $length;
                } elseif ($current + 1 + $length <= $maxChars) {
                    $current += 1 + $length;
                } else {
                    $lines++;
                    $current = $length;
                }
            }

            return $lines;
        };

        $estimateRowHeightMm = static function (array $row, bool $showTon) use (
            $rowHeightMm,
            $tableWidthMm,
            $estimateLines,
        ): float {
            $widths = $showTon
                ? ['no_label' => 11.0, 'jenis_kayu' => 23.0, 'no_spk_tujuan' => 14.0]
                : ['no_label' => 12.0, 'jenis_kayu' => 26.0, 'no_spk_tujuan' => 14.0];

            $lines = 1;
            foreach ($widths as $key => $widthPercent) {
                $text = trim((string) ($row[$key] ?? ''));
                if ($text === '') {
                    continue;
                }
                $innerWidthMm = max(4.0, ($tableWidthMm * $widthPercent) / 100.0 - 2.6);
                $maxChars = max(1, (int) floor($innerWidthMm / 1.55));
                $lines = max($lines, $estimateLines($text, $maxChars));
            }

            return $rowHeightMm + 1.8 * ($lines - 1);
        };

        foreach ($blocks as $block) {
            $leftRemaining = $block['left_rows'];
            $rightRemaining = $block['right_rows'];
            $leftHeights = array_map(
                fn(array $row): float => $estimateRowHeightMm($row, $block['show_ton']),
                $leftRemaining,
            );
            $rightHeights = array_map(
                fn(array $row): float => $estimateRowHeightMm($row, $block['show_ton']),
                $rightRemaining,
            );
            $firstChunk = true;
            $leftTotalShown = false;
            $rightTotalShown = false;

            if ($leftRemaining === [] && $rightRemaining === []) {
                $blockHeight = $pairOverheadMm + $rowHeightMm + $sectionGapMm + $rendemenHeightMm;
                if ($usedHeightMm + $blockHeight > $pageHeightMm) {
                    $flushPage();
                }

                $currentPage['blocks'][] = [
                    'name' => $block['name'],
                    'left_rows' => [],
                    'right_rows' => [],
                    'left_totals' => $block['left_totals'],
                    'right_totals' => $block['right_totals'],
                    'show_left_empty' => true,
                    'show_right_empty' => true,
                    'show_left_total' => true,
                    'show_right_total' => true,
                    'show_ton' => $block['show_ton'],
                    'rendemen' => $block['rendemen'],
                ];
                $usedHeightMm += $blockHeight;
                continue;
            }

            while ($leftRemaining !== [] || $rightRemaining !== []) {
                $available = $pageHeightMm - $usedHeightMm;
                $availableForRows = $available - $pairOverheadMm - $sectionGapMm - $rendemenHeightMm;

                if ($availableForRows < $rowHeightMm) {
                    if ($currentPage['blocks'] !== []) {
                        $flushPage();
                        continue;
                    }
                    $availableForRows = max($availableForRows, $rowHeightMm);
                }

                $leftTake = 0;
                $leftHeight = 0.0;
                foreach ($leftHeights as $height) {
                    if ($leftHeight + $height > $availableForRows) {
                        break;
                    }
                    $leftHeight += $height;
                    $leftTake++;
                }

                $rightTake = 0;
                $rightHeight = 0.0;
                foreach ($rightHeights as $height) {
                    if ($rightHeight + $height > $availableForRows) {
                        break;
                    }
                    $rightHeight += $height;
                    $rightTake++;
                }

                if ($leftTake === 0 && $rightTake === 0) {
                    if ($currentPage['blocks'] !== []) {
                        $flushPage();
                        continue;
                    }
                    if ($leftHeights !== []) {
                        $leftTake = 1;
                        $leftHeight = $leftHeights[0];
                    } else {
                        $rightTake = 1;
                        $rightHeight = $rightHeights[0];
                    }
                }

                $leftChunk = array_splice($leftRemaining, 0, $leftTake);
                $rightChunk = array_splice($rightRemaining, 0, $rightTake);
                array_splice($leftHeights, 0, $leftTake);
                array_splice($rightHeights, 0, $rightTake);
                $isLastLeft = $leftRemaining === [];
                $isLastRight = $rightRemaining === [];
                $completes = $isLastLeft && $isLastRight;

                $showLeftTotal = !$leftTotalShown && $isLastLeft && ($leftChunk !== [] || $firstChunk);
                $showRightTotal = !$rightTotalShown && $isLastRight && ($rightChunk !== [] || $firstChunk);
                if ($showLeftTotal) {
                    $leftTotalShown = true;
                }
                if ($showRightTotal) {
                    $rightTotalShown = true;
                }

                $currentPage['blocks'][] = [
                    'name' => $block['name'],
                    'left_rows' => $leftChunk,
                    'right_rows' => $rightChunk,
                    'left_totals' => $block['left_totals'],
                    'right_totals' => $block['right_totals'],
                    'show_left_empty' => $firstChunk && $leftChunk === [],
                    'show_right_empty' => $firstChunk && $rightChunk === [],
                    'show_left_total' => $showLeftTotal,
                    'show_right_total' => $showRightTotal,
                    'show_ton' => $block['show_ton'],
                    'rendemen' => $completes ? $block['rendemen'] : null,
                ];

                $usedHeightMm +=
                    $pairOverheadMm +
                    max($leftHeight, $rightHeight) +
                    $sectionGapMm +
                    ($completes ? $rendemenHeightMm : 0);
                $firstChunk = false;

                if (!$completes) {
                    $flushPage();
                }
            }
        }

        if ($currentPage['blocks'] !== []) {
            $flushPage();
        }
        if ($pages === []) {
            $pages[] = ['blocks' => []];
        }
    @endphp

    @foreach ($pages as $pageIndex => $page)
        <div class="page-block {{ $pageIndex === count($pages) - 1 ? 'last-page' : '' }}">
            <h1 class="report-title">Laporan Bongkar Susun</h1>
            <div class="report-subtitle">No. Bongkar Susun : {{ $meta['no_bongkar_susun'] ?? '' }}</div>

            @foreach ($page['blocks'] as $block)
                <div class="process-label">{{ $block['name'] }}</div>

                <table class="section-title-grid">
                    <tr>
                        <td>Input</td>
                        <td>Output</td>
                    </tr>
                </table>

                <table class="split-grid">
                    <tr>
                        <td class="left-pane">
                            @include('reports.partials.produksi-detail-table', [
                                'rows' => $block['left_rows'],
                                'totals' => $block['left_totals'],
                                'emptyMessage' => 'Data input tidak tersedia.',
                                'showEmpty' => $block['show_left_empty'],
                                'showTotal' => $block['show_left_total'],
                                'showTon' => $block['show_ton'] ?? false,
                                'fmtInt' => $fmtInt,
                                'fmt4' => $fmt4,
                            ])
                        </td>
                        <td class="right-pane">
                            @include('reports.partials.produksi-detail-table', [
                                'rows' => $block['right_rows'],
                                'totals' => $block['right_totals'],
                                'emptyMessage' => 'Data output tidak tersedia.',
                                'showEmpty' => $block['show_right_empty'],
                                'showTotal' => $block['show_right_total'],
                                'showTon' => $block['show_ton'] ?? false,
                                'fmtInt' => $fmtInt,
                                'fmt4' => $fmt4,
                            ])
                        </td>
                    </tr>
                </table>

                @if ($block['rendemen'] !== null)
                    <p class="rendemen-line">
                        Rendemen : ({{ $block['rendemen']['numerator'] }}) /
                        {{ $block['rendemen']['denominator'] }}
                        = {{ $block['rendemen']['percent'] }}
                    </p>
                @endif
            @endforeach
        </div>
    @endforeach

    @include('reports.partials.pdf-reference-footer')
</body>

</html>
