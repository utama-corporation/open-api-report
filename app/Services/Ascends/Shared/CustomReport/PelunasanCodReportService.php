<?php

namespace App\Services\Ascends\Shared\CustomReport;

use Carbon\Carbon;
use RuntimeException;
use Throwable;
use XMLReader;

/**
 * Laporan Pelunasan COD & CBD.
 *
 * Layout mengikuti Laporan Penjualan Harian COD & CBD: data dikelompokkan
 * per Remark (Ket), dengan Grand Total dan blok tanda tangan.
 */
class PelunasanCodReportService
{
    private const TITLE = 'Laporan Pelunasan COD & CBD';

    private const SECTION_ORDER = ['COD', 'CBD'];

    public function buildReportDataFromXml(string $xmlContents, string $sourceLabel = 'request xml payload', array $filters = []): array
    {
        $parsed = $this->parseRows($xmlContents, $sourceLabel);
        $rows = $parsed['rows'];

        if ($rows === [] && $parsed['saw_data']) {
            throw new RuntimeException('Data tidak ditemukan pada XML.');
        }

        $sections = $this->groupSections($rows);

        return [
            'title' => self::TITLE,
            'company' => '',
            'period_label' => $this->resolvePeriodLabel($filters, $rows),
            'source_file' => $sourceLabel,
            'sections' => $sections,
            'grand_total_total' => round((float) array_sum(array_column($rows, 'total')), 2),
            'grand_total_net' => round((float) array_sum(array_column($rows, 'net_total')), 2),
            'grand_total_amount' => round((float) array_sum(array_column($rows, 'amount')), 2),
            'grand_total_balance' => round((float) array_sum(array_column($rows, 'balance')), 2),
            'printed_by' => trim((string) ($filters['Sys_Username'] ?? $filters['Sys_UserName'] ?? '')),
        ];
    }

    /**
     * @return array{rows: list<array<string, mixed>>, saw_data: bool}
     */
    private function parseRows(string $xmlContents, string $sourceLabel): array
    {
        if (trim($xmlContents) === '') {
            throw new RuntimeException('Data XML kosong.');
        }

        $reader = new XMLReader;
        if (! @$reader->XML($xmlContents, null, LIBXML_NOCDATA | LIBXML_NONET)) {
            throw new RuntimeException("File XML tidak valid: {$sourceLabel}");
        }

        $rows = [];
        $sawData = false;
        while ($reader->read()) {
            if ($reader->nodeType !== XMLReader::ELEMENT) {
                continue;
            }

            if ($reader->depth >= 1) {
                $sawData = true;
            }

            if (strcasecmp($reader->name, 'Table') !== 0) {
                continue;
            }

            $nodeXml = $reader->readOuterXml();
            if (! is_string($nodeXml) || trim($nodeXml) === '') {
                continue;
            }

            $node = @simplexml_load_string($nodeXml, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
            if ($node === false) {
                continue;
            }

            $invoiceNumber = trim((string) $node->InvoiceNumber);
            if ($invoiceNumber === '') {
                continue;
            }

            $total = (float) $node->Total;
            $discAmount = (float) $node->Disc + (float) $node->Disc2;
            $status = trim((string) $node->Status);
            $invoiceDateRaw = trim((string) $node->InvoiceDate);
            $paymentDateRaw = trim((string) $node->DateP);

            $rows[] = [
                'invoice_date' => $this->normalizeDate($invoiceDateRaw),
                'invoice_number' => $invoiceNumber,
                'customer_name' => trim((string) $node->CustomerName),
                'city' => trim((string) $node->BillingCity),
                'remark' => strtoupper(trim((string) $node->Ket)),
                'payment_term' => (int) trim((string) $node->PaymentTerm),
                'age' => (int) trim((string) $node->Age),
                'total' => $total,
                'disc_pct' => $total > 0 ? round($discAmount / $total * 100, 2) : 0.0,
                'net_total' => (float) $node->NetTotal,
                'payment_date' => $this->normalizeDate($paymentDateRaw),
                'amount' => (float) $node->Amount,
                'status' => $status !== '' ? $status : '-',
                'balance' => (float) $node->Balance,
                '_invoice_date' => $invoiceDateRaw,
                '_payment_date' => $paymentDateRaw,
            ];
        }

        $reader->close();

        return ['rows' => $rows, 'saw_data' => $sawData];
    }

    private function normalizeDate(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        try {
            return Carbon::parse($value)->locale('id')->isoFormat('DD-MMM-YY');
        } catch (Throwable) {
            return $value;
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function resolvePeriodLabel(array $filters, array $rows): string
    {
        foreach (['per_date', 'PerDate', 'Per Tanggal', 'Per_x0020_Tanggal', 'per_tanggal', 'PerTanggal', 'Per_Tanggal', 'tanggal', 'Tanggal'] as $key) {
            $date = $this->parseDate(trim((string) ($filters[$key] ?? '')));

            if ($date !== null) {
                return 'Per Tanggal : '.$date->locale('id')->isoFormat('DD-MMM-YY');
            }
        }

        $dates = [];
        foreach ($rows as $row) {
            $date = $this->parseDate((string) ($row['_payment_date'] ?? ''))
                ?? $this->parseDate((string) ($row['_invoice_date'] ?? ''));

            if ($date !== null) {
                $dates[] = $date;
            }
        }

        if ($dates === []) {
            return '';
        }

        $min = min($dates);
        $max = max($dates);

        return $min->isSameDay($max)
            ? 'Per Tanggal : '.$min->locale('id')->isoFormat('DD-MMM-YY')
            : 'Dari '.$min->locale('id')->isoFormat('DD-MMM-YY').' s/d '.$max->locale('id')->isoFormat('DD-MMM-YY');
    }

    private function parseDate(string $value): ?Carbon
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        // Tanggal dari Ascend bisa dd/mm/yyyy; Carbon::parse gagal/membacanya sebagai m/d/Y.
        if (preg_match('#^\d{1,2}/\d{1,2}/\d{4}$#', $value) === 1) {
            try {
                return Carbon::createFromFormat('d/m/Y', $value);
            } catch (Throwable) {
                return null;
            }
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function groupSections(array $rows): array
    {
        $groups = [];

        foreach ($rows as $row) {
            $key = $row['remark'] !== '' ? $row['remark'] : 'LAINNYA';

            $groups[$key] ??= [
                'label' => $key,
                'rows' => [],
                'total' => 0.0,
                'net_total' => 0.0,
                'amount' => 0.0,
                'balance' => 0.0,
            ];

            $groups[$key]['rows'][] = $row;
            $groups[$key]['total'] += $row['total'];
            $groups[$key]['net_total'] += $row['net_total'];
            $groups[$key]['amount'] += $row['amount'];
            $groups[$key]['balance'] += $row['balance'];
        }

        uksort($groups, function (string $a, string $b): int {
            $orderA = array_search($a, self::SECTION_ORDER, true);
            $orderB = array_search($b, self::SECTION_ORDER, true);

            $orderA = $orderA === false ? count(self::SECTION_ORDER) : $orderA;
            $orderB = $orderB === false ? count(self::SECTION_ORDER) : $orderB;

            return $orderA === $orderB ? strcmp($a, $b) : $orderA <=> $orderB;
        });

        $sections = [];
        foreach ($groups as $group) {
            usort($group['rows'], function (array $a, array $b): int {
                $dateA = $this->parseDate((string) ($a['_payment_date'] ?? ''))
                    ?? $this->parseDate((string) ($a['_invoice_date'] ?? ''));
                $dateB = $this->parseDate((string) ($b['_payment_date'] ?? ''))
                    ?? $this->parseDate((string) ($b['_invoice_date'] ?? ''));

                $timeA = $dateA?->getTimestamp() ?? PHP_INT_MAX;
                $timeB = $dateB?->getTimestamp() ?? PHP_INT_MAX;

                return $timeA === $timeB
                    ? strcmp((string) $a['invoice_number'], (string) $b['invoice_number'])
                    : $timeA <=> $timeB;
            });

            $group['total'] = round($group['total'], 2);
            $group['net_total'] = round($group['net_total'], 2);
            $group['amount'] = round($group['amount'], 2);
            $group['balance'] = round($group['balance'], 2);

            $sections[] = $group;
        }

        return $sections;
    }
}
