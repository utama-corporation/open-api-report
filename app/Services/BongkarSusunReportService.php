<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BongkarSusunReportService
{
    /**
     * Urutan proses yang selalu ditampilkan pada laporan.
     *
     * @var array<string, string>
     */
    public const PROCESSES = [
        'ST' => 'Sawntimber',
        'S4S' => 'S4S',
        'FJ' => 'FINGER JOINT',
        'MLD' => 'MOULDING',
        'LMT' => 'LAMINATING',
        'CCA' => 'CROSS CUT AKHIR',
        'SND' => 'SANDING',
        'BJ' => 'PACKING / BARANG JADI',
    ];

    private const EXPECTED_COLUMNS = [
        'NoBongkarSusun',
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
    public function fetch(string $noBongkarSusun): array
    {
        $rows = $this->fetchRows($noBongkarSusun);
        $report = $this->buildReportData($noBongkarSusun, $rows);

        if (($report['meta']['no_bongkar_susun'] ?? null) === null) {
            throw new RuntimeException('Data bongkar susun tidak ditemukan.');
        }

        return $report;
    }

    /**
     * @param  array<int, array<string, mixed>|object>  $rows
     * @return array<string, mixed>
     */
    public function buildReportData(string $noBongkarSusun, array $rows): array
    {
        $header = [
            'no_bongkar_susun' => null,
            'tanggal' => null,
        ];
        $buckets = [];
        foreach (array_keys(self::PROCESSES) as $code) {
            $buckets[$code] = ['Input' => [], 'Output' => []];
        }

        foreach ($rows as $rawRow) {
            $row = (array) $rawRow;

            if ($header['no_bongkar_susun'] === null) {
                $headerNo = trim((string) ($row['NoBongkarSusun'] ?? ''));
                if ($headerNo !== '') {
                    $header['no_bongkar_susun'] = $headerNo;
                }
                $header['tanggal'] = $this->parseDate($row['Tanggal'] ?? null);
            }

            $code = strtoupper(trim((string) ($row['Proses'] ?? '')));
            $direction = ucfirst(strtolower(trim((string) ($row['Arah'] ?? ''))));
            $label = trim((string) ($row['NoLabel'] ?? ''));

            if ($code === '' || $label === '' || ! isset($buckets[$code])) {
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

        $processes = [];
        $totalInputRows = 0;
        $totalOutputRows = 0;
        $totalInputKubik = 0.0;
        $totalOutputKubik = 0.0;

        foreach (self::PROCESSES as $code => $name) {
            $inputRows = $buckets[$code]['Input'];
            $outputRows = $buckets[$code]['Output'];
            $inputTotals = $this->calculateTotals($inputRows);
            $outputTotals = $this->calculateTotals($outputRows);
            $rendemenBasis = $code === 'ST' ? 'ton' : 'kubik';
            $rendemen = $inputTotals[$rendemenBasis] > 0
                ? ($outputTotals[$rendemenBasis] / $inputTotals[$rendemenBasis]) * 100.0
                : null;

            $processes[] = [
                'code' => $code,
                'name' => $name,
                'input_rows' => $inputRows,
                'output_rows' => $outputRows,
                'input_totals' => $inputTotals,
                'output_totals' => $outputTotals,
                'rendemen' => $rendemen,
            ];

            $totalInputRows += count($inputRows);
            $totalOutputRows += count($outputRows);
            $totalInputKubik += $inputTotals['kubik'];
            $totalOutputKubik += $outputTotals['kubik'];
        }

        return [
            'meta' => [
                'source' => 'stored_procedure',
                'stored_procedure' => (string) config('reports.bongkar_susun.stored_procedure', 'SPWps_LapBongkarSusun'),
                'no_bongkar_susun' => $header['no_bongkar_susun'],
                'tanggal' => $header['tanggal'],
            ],
            'processes' => $processes,
            'summary' => [
                'process_count' => count($processes),
                'input_row_count' => $totalInputRows,
                'output_row_count' => $totalOutputRows,
                'input_kubik' => round($totalInputKubik, 4),
                'output_kubik' => round($totalOutputKubik, 4),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function healthCheck(string $noBongkarSusun): array
    {
        $rows = $this->fetchRows($noBongkarSusun);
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
    private function fetchRows(string $noBongkarSusun): array
    {
        $connectionName = config('reports.bongkar_susun.database_connection');
        $procedure = (string) config('reports.bongkar_susun.stored_procedure', 'SPWps_LapBongkarSusun');

        if (! preg_match('/^[A-Za-z0-9_$.]+$/', $procedure)) {
            throw new RuntimeException('Nama stored procedure tidak valid.');
        }

        try {
            $rows = DB::connection($connectionName ?: null)
                ->select("SET NOCOUNT ON; EXEC {$procedure} ?", [$noBongkarSusun]);
        } catch (\Throwable $exception) {
            throw new RuntimeException(
                'Gagal mengambil data laporan bongkar susun: '.$exception->getMessage(),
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
