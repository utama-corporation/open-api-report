<?php

namespace App\Services\Ascends\Shared\CustomReport;

use Carbon\Carbon;
use RuntimeException;
use Throwable;
use XMLReader;

/**
 * Laporan Pelunasan COD.
 *
 * Tahap awal: payload XML dicatat ke storage/logs agar struktur field dari
 * Ascend bisa diperiksa sebelum layout final ditentukan.
 */
class PelunasanCodReportService
{
    private const TITLE = 'Laporan Pelunasan COD';

    public function buildReportDataFromXml(string $xmlContents, string $sourceLabel = 'request xml payload', array $filters = []): array
    {
        if (trim($xmlContents) === '') {
            throw new RuntimeException('Data XML kosong.');
        }

        try {
            $rows = $this->parseRows($xmlContents, $sourceLabel);
        } catch (RuntimeException $exception) {
            $this->logPayload($xmlContents, $sourceLabel, $filters, []);
            throw $exception;
        }

        $this->logPayload($xmlContents, $sourceLabel, $filters, $rows);

        if ($rows === []) {
            throw new RuntimeException('Data <Table> tidak ditemukan pada XML.');
        }

        $company = trim((string) ($filters['DB_CompanyName'] ?? $filters['company'] ?? ''));

        return [
            'title' => self::TITLE,
            'company' => $company,
            'period_label' => $this->resolvePeriodLabel($filters, $rows),
            'source_file' => $sourceLabel,
            'printed_by' => trim((string) ($filters['Sys_Username'] ?? $filters['Sys_UserName'] ?? '')),
            'headers' => array_keys($rows[0]),
            'rows' => $rows,
            'row_count' => count($rows),
        ];
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function parseRows(string $xmlContents, string $sourceLabel): array
    {
        $reader = new XMLReader;
        if (! @$reader->XML($xmlContents, null, LIBXML_NOCDATA | LIBXML_NONET)) {
            throw new RuntimeException("File XML tidak valid: {$sourceLabel}");
        }

        $rows = [];
        while ($reader->read()) {
            if ($reader->nodeType !== XMLReader::ELEMENT || strcasecmp($reader->name, 'Table') !== 0) {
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

            $row = [];
            foreach ($node->children() as $key => $value) {
                $cleanKey = trim(str_replace('_x0020_', ' ', (string) $key));
                $row[$cleanKey] = trim((string) $value);
            }

            if ($row !== []) {
                $rows[] = $row;
            }
        }

        $reader->close();

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<int, array<string, string>>  $rows
     */
    private function logPayload(string $xmlContents, string $sourceLabel, array $filters, array $rows): void
    {
        $logDir = storage_path('logs');
        if (! is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }

        // Payload terakhir disimpan utuh supaya semua field bisa diperiksa.
        @file_put_contents($logDir.'/pelunasan-cod-last.xml', $xmlContents, LOCK_EX);

        $safeFilters = $filters;
        unset($safeFilters['xml'], $safeFilters['xml_file'], $safeFilters['xml_file_st'], $safeFilters['xml_file_kk_kt']);

        foreach ($safeFilters as $key => $value) {
            if (is_string($value) && strlen($value) > 1000) {
                $safeFilters[$key] = substr($value, 0, 1000).'...';
            }
        }

        @file_put_contents($logDir.'/pelunasan-cod.log', json_encode([
            'time' => now()->toIso8601String(),
            'source' => $sourceLabel,
            'xml_bytes' => strlen($xmlContents),
            'filters' => $safeFilters,
            'headers' => array_keys($rows[0] ?? []),
            'row_count' => count($rows),
            'sample_rows' => array_slice($rows, 0, 5),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<int, array<string, string>>  $rows
     */
    private function resolvePeriodLabel(array $filters, array $rows): string
    {
        $perDate = trim((string) ($filters['per_date'] ?? $filters['PerDate'] ?? $filters['tanggal'] ?? ''));
        $date = $this->parseDate($perDate);

        if ($date !== null) {
            return 'Tanggal '.$date->locale('id')->isoFormat('DD-MMM-YY');
        }

        $dates = [];
        foreach ($rows as $row) {
            foreach (['Tanggal', 'Tgl', 'Date', 'PaymentDate', 'TglPelunasan', 'TglBayar', 'InvoiceDate'] as $key) {
                if (! isset($row[$key]) || trim($row[$key]) === '') {
                    continue;
                }

                $parsed = $this->parseDate($row[$key]);
                if ($parsed !== null) {
                    $dates[] = $parsed;
                }

                break;
            }
        }

        if ($dates === []) {
            return '';
        }

        $min = min($dates);
        $max = max($dates);

        return $min->isSameDay($max)
            ? 'Tanggal '.$min->locale('id')->isoFormat('DD-MMM-YY')
            : 'Dari '.$min->locale('id')->isoFormat('DD-MMM-YY').' s/d '.$max->locale('id')->isoFormat('DD-MMM-YY');
    }

    private function parseDate(string $value): ?Carbon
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
}
