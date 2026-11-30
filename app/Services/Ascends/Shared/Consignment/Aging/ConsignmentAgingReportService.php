<?php

namespace App\Services\Ascends\Shared\Consignment\Aging;

use Carbon\Carbon;
use RuntimeException;
use Throwable;
use XMLReader;

/**
 * Laporan Umur Konsinyasi.
 *
 * Dataset Ascend: record <aging>/<umur>/<age>, satu baris per item konsinyasi.
 * Usia (hari) = tanggal laporan (PerDate, default hari ini) - MutationDate.
 */
class ConsignmentAgingReportService
{
    private const TITLE = 'Laporan Umur Konsinyasi';

    public function buildReportDataFromXml(string $xmlContents, string $sourceLabel = 'request xml payload', array $filters = []): array
    {
        $reportDate = $this->resolveReportDate($filters);
        $items = $this->parseXml($xmlContents, $sourceLabel, $reportDate);

        return [
            'title' => self::TITLE,
            'company' => '',
            'period_label' => 'Per Tanggal : '.$reportDate->locale('id')->isoFormat('DD-MMM-YY'),
            'items' => $items,
            'grand_totals' => [
                'qty' => round((float) array_sum(array_column($items, 'qty')), 2),
                'age_days' => (int) array_sum(array_column($items, 'age_days')),
                'total_cog' => round((float) array_sum(array_column($items, 'total_cog')), 2),
            ],
            'printed_by' => '',
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function parseXml(string $xmlContents, string $sourceLabel, Carbon $reportDate): array
    {
        if (trim($xmlContents) === '') {
            throw new RuntimeException('Data XML kosong.');
        }

        $reader = new XMLReader;
        if (! @$reader->XML($xmlContents, null, LIBXML_NOCDATA | LIBXML_NONET)) {
            throw new RuntimeException("File XML tidak valid: {$sourceLabel}");
        }

        $items = [];
        $sawData = false;

        while ($reader->read()) {
            if ($reader->nodeType !== XMLReader::ELEMENT) {
                continue;
            }

            if ($reader->depth >= 1) {
                $sawData = true;
            }

            if (! in_array($reader->name, ['aging', 'umur', 'age'], true)) {
                continue;
            }

            $recordXml = $reader->readOuterXml();
            if (! is_string($recordXml) || trim($recordXml) === '') {
                continue;
            }

            $node = @simplexml_load_string($recordXml, 'SimpleXMLElement', LIBXML_NOCDATA);
            if ($node === false) {
                continue;
            }

            $fields = [];
            foreach ($node->children() as $key => $value) {
                if ($value->children()->count() > 0) {
                    continue;
                }

                $fields[(string) $key] = trim((string) $value);
            }

            $invoiceNo = $fields['InvoiceNumber'] ?? $fields['SourceInvoiceNumber'] ?? '';
            $date = $this->parseDate($fields['MutationDate'] ?? $fields['SendDate'] ?? '');

            if ($invoiceNo === '' && $date === null) {
                continue;
            }

            $qty = $fields['QtyBalance'] ?? $fields['Quantity'] ?? $fields['Qty'] ?? 0;
            $ageDays = isset($fields['AgeDays']) && is_numeric($fields['AgeDays'])
                ? (int) $fields['AgeDays']
                : $this->ageDays($date, $reportDate);

            $items[] = [
                'invoice_no' => $invoiceNo,
                'customer_name' => $fields['CustomerName'] ?? '',
                'item_name' => $fields['ItemName'] ?? '',
                'mutation_date' => $date,
                'mutation_date_label' => $date?->locale('id')->isoFormat('DD-MMM-YY') ?? '',
                'qty' => round((float) $qty, 2),
                'age_days' => $ageDays,
                'unit_cog' => round((float) ($fields['UnitCOG'] ?? 0), 2),
                'total_cog' => round((float) ($fields['COGTotal'] ?? $fields['StockValue'] ?? 0), 2),
            ];
        }

        $reader->close();

        if ($items === [] && $sawData) {
            throw new RuntimeException('Data tidak ditemukan pada XML.');
        }

        usort($items, function (array $a, array $b): int {
            $byDate = ($a['mutation_date']?->getTimestamp() ?? 0) <=> ($b['mutation_date']?->getTimestamp() ?? 0);

            return $byDate !== 0 ? $byDate : (strcmp($a['invoice_no'], $b['invoice_no']) ?: strcmp($a['item_name'], $b['item_name']));
        });

        return $items;
    }

    private function ageDays(?Carbon $mutationDate, Carbon $reportDate): int
    {
        if ($mutationDate === null) {
            return 0;
        }

        $diff = $reportDate->copy()->startOfDay()->getTimestamp() - $mutationDate->copy()->startOfDay()->getTimestamp();

        return max(0, (int) floor($diff / 86400));
    }

    private function resolveReportDate(array $filters): Carbon
    {
        $value = trim((string) ($filters['per_date'] ?? $filters['PerDate'] ?? ''));

        if ($value !== '') {
            try {
                return Carbon::parse($value);
            } catch (Throwable) {
                // fallback ke hari ini
            }
        }

        return Carbon::now();
    }

    private function parseDate(string $value): ?Carbon
    {
        if (trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }
}
