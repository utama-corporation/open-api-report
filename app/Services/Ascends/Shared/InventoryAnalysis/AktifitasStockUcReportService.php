<?php

namespace App\Services\Ascends\Shared\InventoryAnalysis;

use Carbon\Carbon;
use RuntimeException;
use Throwable;
use XMLReader;

/**
 * Laporan Aktifitas Stock UC (Ringkasan Valuasi Persediaan).
 *
 * Kolom mengikuti referensi UC: Saldo Awal, Masuk (Debet), Keluar (Credit),
 * Saldo Akhir, dan HPP. Item diringkas per kategori dan family.
 */
class AktifitasStockUcReportService
{
    private const TITLE = 'Laporan Ringkasan Valuasi Persediaan';

    private const CATEGORY_ORDER = [
        'PERS. LAINNYA' => 1,
        'PERSEDIAAN LAINNYA' => 1,
        'SPAREPART' => 20,
    ];

    private const SUMMARY_ONLY_CATEGORIES = [
        'PERS. LAINNYA' => true,
        'PERSEDIAAN LAINNYA' => true,
    ];

    public function buildReportDataFromXml(string $xmlContents, string $sourceLabel = 'request xml payload', array $filters = []): array
    {
        if (trim($xmlContents) === '') {
            throw new RuntimeException('XML data kosong.');
        }

        $records = $this->parseXml($xmlContents, $sourceLabel);
        $allRows = $records['rows'];

        if ($allRows === []) {
            throw new RuntimeException('Data tidak ditemukan di XML.');
        }

        $grouped = $this->groupByCategoryAndFamily($allRows);
        $grandTotals = $this->calculateGrandTotals($grouped);

        return [
            'title' => self::TITLE,
            'source_file' => $sourceLabel,
            'period_label' => $this->formatPeriodLabel($filters),
            'printed_at' => Carbon::now()->locale('id')->translatedFormat('d F Y H:i'),
            'printed_by' => $records['printed_by'],
            'categories' => $grouped,
            'grand_totals' => $grandTotals,
        ];
    }

    private function parseXml(string $xmlContents, string $sourceLabel): array
    {
        $reader = new XMLReader;

        if (! @$reader->XML($xmlContents, null, LIBXML_NOCDATA | LIBXML_NONET)) {
            throw new RuntimeException("XML tidak valid: {$sourceLabel}");
        }

        $rawRows = [];
        $printedBy = '';

        while ($reader->read()) {
            if ($reader->nodeType !== XMLReader::ELEMENT || strtolower($reader->name) !== 'test') {
                continue;
            }

            $recordXml = $reader->readOuterXML();

            if (! is_string($recordXml) || trim($recordXml) === '') {
                continue;
            }

            $node = @simplexml_load_string($recordXml, 'SimpleXMLElement', LIBXML_NOCDATA);

            if ($node === false) {
                continue;
            }

            if ($printedBy === '') {
                $printedBy = self::resolvePrintedBy($node);
            }

            $itemName = trim((string) ($node->Item_x0020_Name ?? ''));
            if ($itemName === '') {
                continue;
            }

            $rawRows[] = [
                'item_name' => $itemName,
                'category' => trim((string) ($node->Item_x0020_Category ?? '')),
                'family_name' => trim((string) ($node->Item_x0020_Family_x0020_Name ?? '')),
                'beginning' => (float) ($node->Beginning ?? 0),
                'beginning_value' => (float) ($node->Beginning_x0020_Value ?? 0),
                'masuk_qty' => (float) ($node->Debit ?? 0),
                'masuk_value' => (float) ($node->Purchase_x0020_Value ?? 0),
                'keluar_qty' => (float) ($node->Credit ?? 0),
                'keluar_value' => (float) ($node->Usage_x0020_Value ?? 0),
                'ending' => (float) ($node->Ending ?? 0),
                'ending_value' => (float) ($node->Ending_x0020_Value ?? 0),
            ];
        }

        $reader->close();

        if ($rawRows === []) {
            throw new RuntimeException('Data tidak ditemukan di XML.');
        }

        return [
            'rows' => $rawRows,
            'printed_by' => $printedBy,
        ];
    }

    private function resolveCategoryOrder(string $category): int
    {
        return self::CATEGORY_ORDER[$category] ?? 9;
    }

    private function groupByCategoryAndFamily(array $rows): array
    {
        $categoryGroups = [];

        foreach ($rows as $row) {
            $cat = $row['category'] !== '' ? $row['category'] : '(tanpa kategori)';

            if (! isset($categoryGroups[$cat])) {
                $categoryGroups[$cat] = [
                    'category' => $cat,
                    'order' => $this->resolveCategoryOrder($row['category']),
                    'families' => [],
                    'totals' => $this->emptyRowValues(),
                    'is_summary' => isset(self::SUMMARY_ONLY_CATEGORIES[$cat]),
                ];
            }

            if ($categoryGroups[$cat]['is_summary']) {
                $categoryGroups[$cat]['totals'] = $this->accumulateTotals($categoryGroups[$cat]['totals'], $row);

                continue;
            }

            $fam = $row['family_name'] !== '' ? $row['family_name'] : '(tanpa keluarga)';

            if (! isset($categoryGroups[$cat]['families'][$fam])) {
                $categoryGroups[$cat]['families'][$fam] = [
                    'family_name' => $fam,
                    'items' => [],
                    'totals' => $this->emptyRowValues(),
                ];
            }

            $categoryGroups[$cat]['families'][$fam]['items'][] = $row;
        }

        foreach ($categoryGroups as &$catGroup) {
            foreach ($catGroup['families'] as &$family) {
                usort($family['items'], static fn (array $a, array $b): int => strcasecmp($a['item_name'], $b['item_name']));

                $family['totals'] = $this->sumRows($family['items']);
                $catGroup['totals'] = $this->accumulateTotals($catGroup['totals'], $family['totals']);
            }
            unset($family);

            uksort($catGroup['families'], static fn (string $a, string $b): int => strcasecmp($a, $b));
            $catGroup['families'] = array_values($catGroup['families']);
        }
        unset($catGroup);

        uasort($categoryGroups, static fn (array $a, array $b): int => $a['order'] <=> $b['order'] ?: strcasecmp($a['category'], $b['category']));

        return array_values($categoryGroups);
    }

    private function calculateGrandTotals(array $categories): array
    {
        $totals = $this->emptyRowValues();

        foreach ($categories as $cat) {
            $totals = $this->accumulateTotals($totals, $cat['totals']);
        }

        return $totals;
    }

    private function emptyRowValues(): array
    {
        return [
            'beginning' => 0,
            'beginning_value' => 0,
            'masuk_qty' => 0,
            'masuk_value' => 0,
            'keluar_qty' => 0,
            'keluar_value' => 0,
            'ending' => 0,
            'ending_value' => 0,
        ];
    }

    private function sumRows(array $rows): array
    {
        $totals = $this->emptyRowValues();

        foreach ($rows as $row) {
            $totals = $this->accumulateTotals($totals, $row);
        }

        return $totals;
    }

    private function accumulateTotals(array $target, array $source): array
    {
        foreach ($target as $key => $value) {
            $target[$key] = $value + ($source[$key] ?? 0);
        }

        return $target;
    }

    public static function computeItemHpp(float $ending, float $endingValue): float
    {
        return ($ending > 0) ? $endingValue / $ending : 0;
    }

    private function formatPeriodLabel(array $filters): string
    {
        $start = self::parseDate($filters['start_date'] ?? '');
        $end = self::parseDate($filters['end_date'] ?? '');

        if ($start === null && $end === null) {
            $end = Carbon::now();
            $start = $end->copy()->startOfMonth();
        }

        $start ??= $end?->copy();
        $end ??= $start?->copy();

        if ($start === null || $end === null) {
            return '';
        }

        return 'Dari '.$start->locale('id')->translatedFormat('d-M-y').' s/d '.$end->locale('id')->translatedFormat('d-M-y');
    }

    private static function parseDate(string $value): ?Carbon
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    private static function resolvePrintedBy(\SimpleXMLElement $node): string
    {
        $candidateKeys = [
            'Nama_x0020_User',
            'User_x0020_Name',
            'Printed_x0020_By',
            'Created_x0020_By',
        ];

        foreach ($candidateKeys as $key) {
            $value = trim((string) ($node->$key ?? ''));

            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }
}
