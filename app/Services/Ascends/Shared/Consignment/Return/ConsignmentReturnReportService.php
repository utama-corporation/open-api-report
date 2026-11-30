<?php

namespace App\Services\Ascends\Shared\Consignment\Return;

use Carbon\Carbon;
use RuntimeException;
use Throwable;
use XMLReader;

/**
 * Laporan Konsinyasi Pengembalian Barang (Retur).
 *
 * Dataset Ascend: record <return>/<retur>/<returns>, satu baris per pengembalian.
 */
class ConsignmentReturnReportService
{
    private const TITLE = 'Laporan Konsinyasi Pengembalian Barang (Retur)';

    public function buildReportDataFromXml(string $xmlContents, string $sourceLabel = 'request xml payload', array $filters = []): array
    {
        // Sementara: simpan payload untuk verifikasi pemetaan kolom; hapus setelah final.
        @file_put_contents(
            storage_path('logs/ascends-consignment-return-payload.log'),
            json_encode([
                'time' => now()->toIso8601String(),
                'source' => $sourceLabel,
                'xml' => $xmlContents,
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).PHP_EOL,
            FILE_APPEND | LOCK_EX
        );

        $items = $this->parseXml($xmlContents, $sourceLabel);
        $dates = array_values(array_filter(array_column($items, 'mutation_date')));

        return [
            'title' => self::TITLE,
            'company' => '',
            'period_label' => $dates === []
                ? ''
                : 'Dari '.$dates[0]->copy()->startOfMonth()->locale('id')->isoFormat('DD-MMM-YY')
                    .' s/d '.end($dates)->copy()->endOfMonth()->locale('id')->isoFormat('DD-MMM-YY'),
            'items' => $items,
            'grand_totals' => [
                'qty' => round((float) array_sum(array_column($items, 'qty')), 2),
                'total_cog' => round((float) array_sum(array_column($items, 'total_cog')), 2),
            ],
            'printed_by' => '',
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function parseXml(string $xmlContents, string $sourceLabel): array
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

            if (! in_array($reader->name, ['return', 'retur', 'returns'], true)) {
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

            $invoiceNo = $fields['InvoiceNumber'] ?? '';
            $date = $this->parseDate($fields['MutationDate'] ?? '');

            if ($invoiceNo === '' && $date === null) {
                continue;
            }

            $items[] = [
                'invoice_no' => $invoiceNo,
                'customer_name' => $fields['CustomerName'] ?? '',
                'item_name' => $fields['ItemName'] ?? '',
                'mutation_date' => $date,
                'mutation_date_label' => $date?->locale('id')->isoFormat('DD-MMM-YY') ?? '',
                'qty' => round((float) ($fields['Quantity'] ?? 0), 2),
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
