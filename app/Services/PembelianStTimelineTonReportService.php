<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PembelianStTimelineTonReportService
{
    protected string $configKey = 'reports.pembelian_st_timeline_ton';

    /**
     * Output shape:
     * - month_columns: [{ key: 'YYYY-MM', year: 2024, month: 2, label: '02' }]
     * - year_groups: [{ year: 2024, months: ['YYYY-MM', ...] }]
     * - rows: [{ supplier, values: {monthKey => ton}, total_ton }]
     * - totals: { by_month: {monthKey => ton}, grand_total }
     *
     * @return array<string, mixed>
     */
    public function buildReportData(string $startDate, string $endDate): array
    {
        $rows = $this->fetch($startDate, $endDate);

        /** @var array<string, array<string, float>> $bySupplier */
        $bySupplier = [];
        /** @var array<string, float> $totalsByMonth */
        $totalsByMonth = [];
        /** @var array<string, array{key: string, year: int, month: int, label: string}> $monthMeta */
        $monthMeta = [];

        foreach ($rows as $row) {
            $supplier = trim((string) ($row['supplier'] ?? ''));
            $supplier = $supplier !== '' ? $supplier : '-';

            $monthKey = (string) ($row['month_key'] ?? '');
            $monthLabel = (string) ($row['month_label'] ?? $monthKey);
            $year = (int) ($row['year'] ?? 0);
            $month = (int) ($row['month'] ?? 0);

            $ton = (float) ($row['ton'] ?? 0.0);

            if ($monthKey === '') {
                $monthKey = 'Tanpa Periode';
            }

            if (! isset($bySupplier[$supplier])) {
                $bySupplier[$supplier] = [];
            }

            $bySupplier[$supplier][$monthKey] = (float) ($bySupplier[$supplier][$monthKey] ?? 0.0) + $ton;
            $totalsByMonth[$monthKey] = (float) ($totalsByMonth[$monthKey] ?? 0.0) + $ton;

            if (! isset($monthMeta[$monthKey])) {
                $monthMeta[$monthKey] = [
                    'key' => $monthKey,
                    'year' => $year,
                    'month' => $month,
                    'label' => $monthLabel !== '' ? $monthLabel : $monthKey,
                ];
            }
        }

        $monthKeys = array_keys($totalsByMonth);
        usort($monthKeys, function (string $a, string $b): int {
            $da = $this->tryParseMonthKey($a);
            $db = $this->tryParseMonthKey($b);
            if ($da !== null && $db !== null) {
                return $da <=> $db;
            }
            if ($da !== null && $db === null) {
                return -1;
            }
            if ($da === null && $db !== null) {
                return 1;
            }

            return strnatcasecmp($a, $b);
        });

        $monthColumns = [];
        $yearGroups = [];
        foreach ($monthKeys as $key) {
            $meta = $monthMeta[$key] ?? ['key' => $key, 'year' => 0, 'month' => 0, 'label' => $key];
            $monthColumns[] = $meta;

            $y = (int) ($meta['year'] ?? 0);
            if ($y > 0) {
                if (! isset($yearGroups[$y])) {
                    $yearGroups[$y] = ['year' => $y, 'months' => []];
                }
                $yearGroups[$y]['months'][] = $key;
            }
        }

        ksort($yearGroups);

        $supplierKeys = array_keys($bySupplier);
        sort($supplierKeys, SORT_NATURAL | SORT_FLAG_CASE);

        $outRows = [];
        foreach ($supplierKeys as $supplier) {
            $values = [];
            $rowTotal = 0.0;

            foreach ($monthKeys as $monthKey) {
                $v = (float) ($bySupplier[$supplier][$monthKey] ?? 0.0);
                $values[$monthKey] = $v;
                $rowTotal += (float) $v;
            }

            $outRows[] = [
                'supplier' => $supplier,
                'values' => $values,
                'total_ton' => $rowTotal,
            ];
        }

        $grandTotal = array_sum(array_values($totalsByMonth));

        return [
            'month_columns' => array_values($monthColumns),
            'year_groups' => array_values($yearGroups),
            'month_keys' => array_values($monthKeys),
            'rows' => $outRows,
            'totals' => [
                'by_month' => $totalsByMonth,
                'grand_total' => $grandTotal,
            ],
            'summary' => [
                'total_rows' => count($rows),
                'total_suppliers' => count($outRows),
                'total_months' => count($monthKeys),
            ],
        ];
    }

    /**
     * Matriks supplier x tanggal: dipakai Laporan Pembelian ST Time Line Harian (Ton).
     *
     * @return array<string, mixed>
     */
    public function buildDailyReportData(string $startDate, string $endDate): array
    {
        $rows = $this->fetch($startDate, $endDate);

        /** @var array<string, array<string, float>> $bySupplier */
        $bySupplier = [];
        /** @var array<string, float|null> $poBySupplier */
        $poBySupplier = [];
        /** @var array<string, float|null> $sisaBySupplier */
        $sisaBySupplier = [];
        /** @var array<string, float> $totalsByDate */
        $totalsByDate = [];
        /** @var array<string, true> $dateKeySet */
        $dateKeySet = [];

        foreach ($rows as $row) {
            $supplier = trim((string) ($row['supplier'] ?? ''));
            $supplier = $supplier !== '' ? $supplier : '-';

            $poBySupplier[$supplier] ??= $row['po'] ?? null;
            $sisaBySupplier[$supplier] ??= $row['sisa'] ?? null;

            $dateKey = (string) ($row['date_key'] ?? '');
            if ($dateKey === '') {
                $dateKey = 'Tanpa Tanggal';
            }

            $ton = (float) ($row['ton'] ?? 0.0);

            $bySupplier[$supplier][$dateKey] = (float) ($bySupplier[$supplier][$dateKey] ?? 0.0) + $ton;
            $totalsByDate[$dateKey] = (float) ($totalsByDate[$dateKey] ?? 0.0) + $ton;
            $dateKeySet[$dateKey] = true;
        }

        foreach ($this->buildDateRange($startDate, $endDate) as $dateKey) {
            $dateKeySet[$dateKey] = true;
            $totalsByDate[$dateKey] = (float) ($totalsByDate[$dateKey] ?? 0.0);
        }

        $dateKeys = array_keys($dateKeySet);
        usort($dateKeys, function (string $a, string $b): int {
            $da = $this->tryParseDateKey($a);
            $db = $this->tryParseDateKey($b);
            if ($da !== null && $db !== null) {
                return $da <=> $db;
            }
            if ($da !== null) {
                return -1;
            }
            if ($db !== null) {
                return 1;
            }

            return strnatcasecmp($a, $b);
        });

        $dateColumns = [];
        $monthGroups = [];
        foreach ($dateKeys as $dateKey) {
            $monthKey = $dateKey;
            $monthLabel = $dateKey;
            $day = '';
            if ($this->tryParseDateKey($dateKey) !== null) {
                $date = Carbon::parse($dateKey)->locale('id');
                $monthKey = $date->format('Y-m');
                $monthLabel = $date->translatedFormat('M Y');
                $day = $date->format('j');
            }

            $dateColumns[] = [
                'key' => $dateKey,
                'day' => $day,
                'month_key' => $monthKey,
                'month_label' => $monthLabel,
            ];

            $lastIndex = count($monthGroups) - 1;
            if ($lastIndex >= 0 && $monthGroups[$lastIndex]['key'] === $monthKey) {
                $monthGroups[$lastIndex]['count']++;
            } else {
                $monthGroups[] = ['key' => $monthKey, 'label' => $monthLabel, 'count' => 1];
            }
        }

        $supplierKeys = array_keys($bySupplier);
        sort($supplierKeys, SORT_NATURAL | SORT_FLAG_CASE);

        $outRows = [];
        foreach ($supplierKeys as $supplier) {
            $values = [];
            $rowTotal = 0.0;
            foreach ($dateKeys as $dateKey) {
                $value = (float) ($bySupplier[$supplier][$dateKey] ?? 0.0);
                $values[$dateKey] = $value;
                $rowTotal += $value;
            }

            $stats = $this->summarizeTon($values);

            $outRows[] = [
                'supplier' => $supplier,
                'po' => $poBySupplier[$supplier] ?? null,
                'sisa' => $sisaBySupplier[$supplier] ?? null,
                'values' => $values,
                'total_ton' => $rowTotal,
                'min_ton' => $stats['min'],
                'max_ton' => $stats['max'],
                'avg_ton' => $stats['avg'],
            ];
        }

        $grandTotal = array_sum(array_values($totalsByDate));
        $grandStats = $this->summarizeTon($totalsByDate);

        return [
            'date_columns' => $dateColumns,
            'date_keys' => $dateKeys,
            'month_groups' => $monthGroups,
            'rows' => $outRows,
            'totals' => [
                'by_date' => $totalsByDate,
                'grand_total' => $grandTotal,
                'po' => array_sum($poBySupplier),
                'sisa' => array_sum($sisaBySupplier),
                'min_ton' => $grandStats['min'],
                'max_ton' => $grandStats['max'],
                'avg_ton' => $grandStats['avg'],
            ],
            'summary' => [
                'total_rows' => count($rows),
                'total_suppliers' => count($outRows),
                'total_days' => count($dateKeys),
                'total_ton' => $grandTotal,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function healthCheck(string $startDate, string $endDate): array
    {
        $raw = $this->runProcedureQuery($startDate, $endDate);
        $first = (array) ($raw[0] ?? []);
        $detectedColumns = array_keys($first);
        $expectedColumns = config("{$this->configKey}.expected_columns", []);
        $expectedColumns = is_array($expectedColumns) ? array_values($expectedColumns) : [];

        return [
            'is_healthy' => empty(array_diff($expectedColumns, $detectedColumns)),
            'expected_columns' => $expectedColumns,
            'detected_columns' => $detectedColumns,
            'missing_columns' => array_values(array_diff($expectedColumns, $detectedColumns)),
            'extra_columns' => array_values(array_diff($detectedColumns, $expectedColumns)),
            'row_count' => count($raw),
        ];
    }

    /**
     * Normalize stored procedure output into a stable shape:
     * - date_key: "Y-m-d" if parseable
     * - month_key: "Y-m" if parseable
     * - month_label: "m" (02, 03, ...)
     * - supplier: string
     * - ton: float
     * - po, sisa: ?float (nilai per supplier, berulang di tiap tanggal)
     *
     * @return array<int, array{date_key: string, month_key: string, month_label: string, year: int, month: int, supplier: string, ton: float, po: ?float, sisa: ?float}>
     */
    private function fetch(string $startDate, string $endDate): array
    {
        $raw = $this->runProcedureQuery($startDate, $endDate);

        $out = [];
        foreach ($raw as $row) {
            $item = (array) $row;

            $dateRaw = $item['TglLaporan']
                ?? $item['Tanggal']
                ?? $item['Tgl']
                ?? $item['DateCreate']
                ?? $item['DateUsage']
                ?? null;

            [$monthKey, $monthLabel, $year, $month] = $this->normalizeMonth($dateRaw);
            $dateKey = $this->normalizeDateKey($dateRaw);

            $supplier = (string) ($item['NmSupplier'] ?? $item['Supplier'] ?? '');
            $supplier = trim($supplier);

            $tonRaw = $item['STTon'] ?? $item['Ton'] ?? $item['TonST'] ?? $item['TonBerat'] ?? null;
            $ton = (float) ($this->toFloat($tonRaw) ?? 0.0);

            $out[] = [
                'date_key' => $dateKey,
                'month_key' => $monthKey,
                'month_label' => $monthLabel,
                'year' => $year,
                'month' => $month,
                'supplier' => $supplier,
                'ton' => $ton,
                'po' => $this->toFloat($item['PO'] ?? null),
                'sisa' => $this->toFloat($item['Sisa'] ?? null),
            ];
        }

        return $out;
    }

    /**
     * @return array{0: string, 1: string, 2: int, 3: int}
     */
    private function normalizeMonth(mixed $value): array
    {
        if ($value instanceof \DateTimeInterface) {
            $c = Carbon::instance($value)->locale('id');

            return [$c->format('Y-m'), $c->translatedFormat('M'), (int) $c->format('Y'), (int) $c->format('n')];
        }

        if (is_string($value)) {
            $t = trim($value);
            if ($t === '') {
                return ['Tanpa Periode', 'Tanpa Periode', 0, 0];
            }

            try {
                $c = Carbon::parse($t)->locale('id');

                return [$c->format('Y-m'), $c->translatedFormat('M'), (int) $c->format('Y'), (int) $c->format('n')];
            } catch (\Throwable) {
                return [$t, $t, 0, 0];
            }
        }

        if (is_numeric($value)) {
            // Rare, but keep stable.
            $t = (string) $value;

            return [$t, $t, 0, 0];
        }

        return ['Tanpa Periode', 'Tanpa Periode', 0, 0];
    }

    private function tryParseMonthKey(string $key): ?int
    {
        if (! preg_match('/^\\d{4}-\\d{2}$/', $key)) {
            return null;
        }

        try {
            return Carbon::parse($key.'-01')->getTimestamp();
        } catch (\Throwable) {
            return null;
        }
    }

    private function normalizeDateKey(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->format('Y-m-d');
        }

        if (! is_string($value)) {
            return '';
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return '';
        }

        try {
            return Carbon::parse($trimmed)->format('Y-m-d');
        } catch (\Throwable) {
            return $trimmed;
        }
    }

    private function tryParseDateKey(string $key): ?int
    {
        if (! preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $key)) {
            return null;
        }

        try {
            return Carbon::parse($key)->getTimestamp();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Statistik dari hari yang ada transaksinya (nilai kosong/0 tidak dihitung).
     *
     * @param  array<string, float>  $values
     * @return array{min: float, max: float, avg: float}
     */
    private function summarizeTon(array $values): array
    {
        $nonZero = array_values(array_filter(
            $values,
            static fn (float $value): bool => abs($value) > 0.0000001,
        ));

        $count = count($nonZero);
        if ($count === 0) {
            return ['min' => 0.0, 'max' => 0.0, 'avg' => 0.0];
        }

        return [
            'min' => min($nonZero),
            'max' => max($nonZero),
            'avg' => array_sum($nonZero) / $count,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function buildDateRange(string $startDate, string $endDate): array
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();

        if ($start->gt($end)) {
            return [];
        }

        $dates = [];
        $cursor = $start->copy();

        while ($cursor->lte($end)) {
            $dates[] = $cursor->toDateString();
            $cursor->addDay();
        }

        return $dates;
    }

    private function toFloat(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }
        if (! is_string($value)) {
            return null;
        }
        $t = trim($value);
        if ($t === '') {
            return null;
        }
        $t = str_replace(',', '', $t);
        if (! is_numeric($t)) {
            return null;
        }

        return (float) $t;
    }

    /**
     * @return array<int, object>
     */
    private function runProcedureQuery(string $startDate, string $endDate): array
    {
        $configKey = $this->configKey;
        $connectionName = config("{$configKey}.database_connection");
        $procedure = (string) config("{$configKey}.stored_procedure", 'SP_LapPembelianSTTimeline');
        $syntax = (string) config("{$configKey}.call_syntax", 'exec');
        $customQuery = config("{$configKey}.query");
        $parameterCount = (int) config("{$configKey}.parameter_count", 2);

        if ($parameterCount !== 2) {
            throw new RuntimeException('Jumlah parameter laporan Pembelian ST Time Line (Ton) harus 2 (Tanggal Awal dan Tanggal Akhir).');
        }

        if ($procedure === '' && ! is_string($customQuery)) {
            throw new RuntimeException('Stored procedure laporan Pembelian ST Time Line (Ton) belum dikonfigurasi.');
        }

        $connection = DB::connection($connectionName ?: null);
        $driver = $connection->getDriverName();

        if ($driver !== 'sqlsrv' && $syntax !== 'query') {
            throw new RuntimeException(
                'Laporan Pembelian ST Time Line (Ton) dikonfigurasi untuk SQL Server. '
                .'Set PEMBELIAN_ST_TIMELINE_TON_REPORT_CALL_SYNTAX=query jika ingin memakai query manual pada driver lain.',
            );
        }

        if ($syntax === 'query') {
            $query = is_string($customQuery) && trim($customQuery) !== ''
                ? $customQuery
                : throw new RuntimeException('Query manual laporan Pembelian ST Time Line (Ton) belum diisi.');

            return $connection->select($query, str_contains($query, '?') ? [$startDate, $endDate] : []);
        }

        if (! preg_match('/^[A-Za-z0-9_$.]+$/', $procedure)) {
            throw new RuntimeException('Nama stored procedure tidak valid.');
        }

        $sql = match ($syntax) {
            'exec' => "SET NOCOUNT ON; EXEC {$procedure} ?, ?",
            'call' => "CALL {$procedure}(?, ?)",
            default => $driver === 'sqlsrv'
                ? "SET NOCOUNT ON; EXEC {$procedure} ?, ?"
                : "CALL {$procedure}(?, ?)",
        };

        return $connection->select($sql, [$startDate, $endDate]);
    }
}
