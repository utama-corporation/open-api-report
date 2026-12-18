<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BongkarStickReportService
{
    /**
     * Bongkar Stick hanya mencakup proses Sawntimber.
     *
     * @var array<string, string>
     */
    public const PROCESSES = [
        'ST' => 'Sawntimber',
    ];

    private const EXPECTED_COLUMNS = [
        'NoBongkarStick',
        'Tanggal',
        'Proses',
        'Arah',
        'NoUrut',
        'NoLabel',
        'JenisKayuGrade',
        'Tebal',
        'Lebar',
        'Panjang',
        'JmlhBatang',
        'Kubik',
        'Ton',
        'NoSPKTujuan',
    ];

    /**
     * @return array<string, mixed>
     */
    public function fetch(string $noBongkarStick): array
    {
        $rows = $this->fetchRows($noBongkarStick);
        $report = $this->buildReportData($noBongkarStick, $rows);

        if (($report['meta']['no_bongkar_stick'] ?? null) === null) {
            throw new RuntimeException('Data bongkar stick tidak ditemukan.');
        }

        return $report;
    }

    /**
     * @param  array<int, array<string, mixed>|object>  $rows
     * @return array<string, mixed>
     */
    public function buildReportData(string $noBongkarStick, array $rows): array
    {
        $header = [
            'no_bongkar_stick' => null,
            'tanggal' => null,
        ];
        $buckets = [
            'ST' => ['Input' => [], 'Output' => []],
        ];

        foreach ($rows as $rawRow) {
            $row = (array) $rawRow;

            if ($header['no_bongkar_stick'] === null) {
                $headerNo = trim((string) ($row['NoBongkarStick'] ?? ''));
                if ($headerNo !== '') {
                    $header['no_bongkar_stick'] = $headerNo;
                }
                $header['tanggal'] = $this->parseDate($row['Tanggal'] ?? null);
            }

            $code = strtoupper(trim((string) ($row['Proses'] ?? 'ST')));
            $direction = ucfirst(strtolower(trim((string) ($row['Arah'] ?? ''))));
            $label = trim((string) ($row['NoLabel'] ?? ''));

            if ($code !== 'ST' || $label === '') {
                continue;
            }
            if ($direction !== 'Input' && $direction !== 'Output') {
                continue;
            }

            $buckets[$code][$direction][] = [
                'no_label' => $label,
                'jenis_kayu' => trim((string) ($row['JenisKayuGrade'] ?? '')),
                'tebal' => $this->toFloat($row['Tebal'] ?? null),
                'lebar' => $this->toFloat($row['Lebar'] ?? null),
                'panjang' => $this->toFloat($row['Panjang'] ?? null),
                'jmlh_batang' => (int) round($this->toFloat($row['JmlhBatang'] ?? null) ?? 0.0),
                'kubik' => $this->toFloat($row['Kubik'] ?? null) ?? 0.0,
                'ton' => $this->toFloat($row['Ton'] ?? null),
                'no_spk_tujuan' => trim((string) ($row['NoSPKTujuan'] ?? '')),
            ];
        }

        $inputRows = $buckets['ST']['Input'];
        $outputRows = $buckets['ST']['Output'];
        $inputTotals = $this->calculateTotals($inputRows);
        $outputTotals = $this->calculateTotals($outputRows);
        $rendemen = $inputTotals['ton'] > 0
            ? ($outputTotals['ton'] / $inputTotals['ton']) * 100.0
            : null;

        $processes = [[
            'code' => 'ST',
            'name' => self::PROCESSES['ST'],
            'input_rows' => $inputRows,
            'output_rows' => $outputRows,
            'input_totals' => $inputTotals,
            'output_totals' => $outputTotals,
            'rendemen' => $rendemen,
        ]];

        return [
            'meta' => [
                'source' => 'stored_procedure',
                'stored_procedure' => (string) config('reports.bongkar_stick.stored_procedure', 'SPWps_LapBongkarStick'),
                'no_bongkar_stick' => $header['no_bongkar_stick'],
                'tanggal' => $header['tanggal'],
            ],
            'processes' => $processes,
            'summary' => [
                'process_count' => count($processes),
                'input_row_count' => count($inputRows),
                'output_row_count' => count($outputRows),
                'input_kubik' => $inputTotals['kubik'],
                'output_kubik' => $outputTotals['kubik'],
                'input_ton' => $inputTotals['ton'],
                'output_ton' => $outputTotals['ton'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function healthCheck(string $noBongkarStick): array
    {
        $rows = $this->fetchRows($noBongkarStick);
        $detectedColumns = array_keys((array) ($rows[0] ?? []));
        $missingColumns = array_values(array_diff(self::EXPECTED_COLUMNS, $detectedColumns));
        $extraColumns = array_values(array_diff($detectedColumns, self::EXPECTED_COLUMNS));

        return [
            'is_healthy' => $missingColumns === [],
            'expected_columns' => self::EXPECTED_COLUMNS,
            'detected_columns' => $detectedColumns,
            'missing_columns' => $missingColumns,
            'extra_columns' => $extraColumns,
            'row_count' => count($rows),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchRows(string $noBongkarStick): array
    {
        $connectionName = config('reports.bongkar_stick.database_connection');
        $procedure = (string) config('reports.bongkar_stick.stored_procedure', 'SPWps_LapBongkarStick');

        if (! preg_match('/^[A-Za-z0-9_$.]+$/', $procedure)) {
            throw new RuntimeException('Nama stored procedure tidak valid.');
        }

        try {
            $rows = DB::connection($connectionName ?: null)
                ->select("SET NOCOUNT ON; EXEC {$procedure} ?", [$noBongkarStick]);
        } catch (\Throwable $exception) {
            throw new RuntimeException(
                'Gagal mengambil data laporan bongkar stick: '.$exception->getMessage(),
                0,
                $exception,
            );
        }

        return array_map(static fn ($row): array => (array) $row, $rows);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{count: int, jmlh_batang: int, kubik: float, ton: float}
     */
    private function calculateTotals(array $rows): array
    {
        $totalBatang = 0;
        $totalKubik = 0.0;
        $totalTon = 0.0;
        $uniqueLabels = [];

        foreach ($rows as $row) {
            $totalBatang += (int) ($row['jmlh_batang'] ?? 0);
            $totalKubik += (float) ($row['kubik'] ?? 0);
            $totalTon += (float) ($row['ton'] ?? 0);

            $label = trim((string) ($row['no_label'] ?? ''));
            if ($label !== '') {
                $uniqueLabels[$label] = true;
            }
        }

        return [
            'count' => count($uniqueLabels),
            'jmlh_batang' => $totalBatang,
            'kubik' => round($totalKubik, 4),
            'ton' => round($totalTon, 4),
        ];
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        try {
            return Carbon::parse((string) $value);
        } catch (\Throwable) {
            return null;
        }
    }

    private function toFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (float) $value : null;
    }
}
