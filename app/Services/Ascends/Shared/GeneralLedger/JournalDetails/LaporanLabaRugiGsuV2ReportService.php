<?php

namespace App\Services\Ascends\Shared\GeneralLedger\JournalDetails;

use Carbon\Carbon;
use RuntimeException;
use Throwable;
use XMLReader;

class LaporanLabaRugiGsuV2ReportService
{
    private const TITLE = 'Laporan Laba Rugi';

    private const GROUP_ORDER = [
        'PL FURNITURE',
        'ENAMEL',
        'PL LEMARI',
        'FURNITURE LIPAT',
        'PL HOUSEWARE',
        'STAINLESS',
        'SAPU',
    ];

    private const PREFIX_SALES = '411';

    private const PREFIX_DISCOUNT = '431';

    private const PREFIX_RETURN = '451';

    private const PREFIX_HPP = '516';

    public function buildReportDataFromXml(string $xmlContents, string $sourceLabel = 'request xml payload', array $filters = []): array
    {
        $allRows = $this->parseXml($xmlContents, $sourceLabel);

        if ($allRows === []) {
            throw new RuntimeException('Data jurnal tidak ditemukan pada XML.');
        }

        $startDate = trim((string) ($filters['Date.StartDate'] ?? $filters['Date_StartDate'] ?? $filters['StartDate'] ?? $filters['start_date'] ?? ''));
        $endDate = trim((string) ($filters['Date.EndDate'] ?? $filters['Date_EndDate'] ?? $filters['EndDate'] ?? $filters['end_date'] ?? ''));

        return $this->buildReportDataFromRows($allRows, $startDate, $endDate);
    }

    /**
     * @param  array<int, array<string, string>>  $allRows  baris dengan key Account Code/Account Name/Voucher Date/Amount DB/Amount CR
     */
    public function buildReportDataFromRows(array $allRows, string $startDate, string $endDate, ?string $periodLabel = null): array
    {
        if ($allRows === []) {
            throw new RuntimeException('Data jurnal tidak ditemukan.');
        }

        $bulanB = $this->parseDateSafe($endDate)?->startOfMonth() ?? now()->startOfMonth();
        $bulanA = $bulanB->copy()->subMonthNoOverflow()->startOfMonth();

        $aggregated = $this->aggregate($allRows, $bulanB->format('Y-m'), $bulanA->format('Y-m'));

        if ($aggregated === []) {
            throw new RuntimeException('Tidak ada data yang memenuhi kriteria.');
        }

        $totalSalesB = 0.0;
        $totalSalesA = 0.0;
        foreach ($aggregated as $group) {
            $totalSalesB += $group['sales']['b'];
            $totalSalesA += $group['sales']['a'];
        }

        $summary = [];
        $groups = [];

        foreach (self::GROUP_ORDER as $groupName) {
            if (! isset($aggregated[$groupName])) {
                continue;
            }

            $group = $aggregated[$groupName];
            $salesB = $group['sales']['b'];
            $salesA = $group['sales']['a'];
            $discountB = $group['discount']['b'];
            $discountA = $group['discount']['a'];
            $returnB = $group['return']['b'];
            $returnA = $group['return']['a'];
            $hppB = $group['hpp']['b'];
            $hppA = $group['hpp']['a'];
            $nettoB = $salesB + $discountB + $returnB;
            $nettoA = $salesA + $discountA + $returnA;
            $labaB = $nettoB - $hppB;
            $labaA = $nettoA - $hppA;

            $summary[] = [
                'label' => 'PENJUALAN '.$groupName,
                'amount_b' => $salesB,
                'amount_a' => $salesA,
                'selisih' => $this->computeSelisih($salesB, $salesA),
                'is_total' => false,
            ];

            $groups[] = [
                'name' => $groupName,
                'rows' => [
                    [
                        'label' => 'PENJUALAN '.$groupName,
                        'amount_b' => $salesB,
                        'amount_a' => $salesA,
                        'rasio_b' => $totalSalesB > 0 ? round($salesB / $totalSalesB * 100, 2) : 0.0,
                        'rasio_a' => $totalSalesA > 0 ? round($salesA / $totalSalesA * 100, 2) : 0.0,
                        'selisih' => $this->computeSelisih($salesB, $salesA),
                        'is_total' => false,
                    ],
                    [
                        'label' => 'POT. PENJUALAN '.$groupName,
                        'amount_b' => $discountB,
                        'amount_a' => $discountA,
                        'rasio_b' => $salesB != 0 ? round($discountB / $salesB * 100, 2) : 0.0,
                        'rasio_a' => $salesA != 0 ? round($discountA / $salesA * 100, 2) : 0.0,
                        'selisih' => $this->computeSelisih($discountB, $discountA),
                        'is_total' => false,
                    ],
                    [
                        'label' => 'RETUR PENJUALAN '.$groupName,
                        'amount_b' => $returnB,
                        'amount_a' => $returnA,
                        'rasio_b' => $salesB != 0 ? round($returnB / $salesB * 100, 2) : 0.0,
                        'rasio_a' => $salesA != 0 ? round($returnA / $salesA * 100, 2) : 0.0,
                        'selisih' => $this->computeSelisih($returnB, $returnA),
                        'is_total' => false,
                    ],
                    [
                        'label' => 'TOTAL NETTO PENJUALAN '.$groupName,
                        'amount_b' => $nettoB,
                        'amount_a' => $nettoA,
                        'rasio_b' => null,
                        'rasio_a' => null,
                        'selisih' => $this->computeSelisih($nettoB, $nettoA),
                        'is_total' => false,
                    ],
                    [
                        'label' => 'HPP '.$groupName,
                        'amount_b' => $hppB,
                        'amount_a' => $hppA,
                        'rasio_b' => $nettoB != 0 ? round($hppB / $nettoB * 100, 2) : 0.0,
                        'rasio_a' => $nettoA != 0 ? round($hppA / $nettoA * 100, 2) : 0.0,
                        'selisih' => $this->computeSelisih($hppB, $hppA),
                        'is_total' => false,
                    ],
                    [
                        'label' => 'LABA (RUGI) KOTOR '.$groupName,
                        'amount_b' => $labaB,
                        'amount_a' => $labaA,
                        'rasio_b' => $nettoB != 0 ? round($labaB / $nettoB * 100, 2) : 0.0,
                        'rasio_a' => $nettoA != 0 ? round($labaA / $nettoA * 100, 2) : 0.0,
                        'selisih' => $this->computeSelisih($labaB, $labaA),
                        'is_total' => true,
                    ],
                ],
            ];
        }

        $summary[] = [
            'label' => 'TOTAL PENJUALAN',
            'amount_b' => $totalSalesB,
            'amount_a' => $totalSalesA,
            'selisih' => $this->computeSelisih($totalSalesB, $totalSalesA),
            'is_total' => true,
        ];

        return [
            'title' => self::TITLE,
            'company' => '',
            'period_label' => $periodLabel ?? 'Dari '.$bulanB->copy()->startOfMonth()->locale('id')->isoFormat('DD-MMM-YY').' s/d '.$bulanB->copy()->endOfMonth()->locale('id')->isoFormat('DD-MMM-YY'),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'bulan_b_label' => $bulanB->locale('id')->isoFormat('MMM-YY'),
            'bulan_a_label' => $bulanA->locale('id')->isoFormat('MMM-YY'),
            'printed_by' => '',
            'summary' => $summary,
            'groups' => $groups,
        ];
    }

    private function parseXml(string $xmlContents, string $sourceLabel): array
    {
        if (trim($xmlContents) === '') {
            throw new RuntimeException('Data XML kosong.');
        }

        $reader = new XMLReader;
        if (! @$reader->XML($xmlContents, null, LIBXML_NOCDATA | LIBXML_NONET)) {
            throw new RuntimeException("File XML tidak valid: {$sourceLabel}");
        }

        $rows = [];
        while ($reader->read()) {
            if ($reader->nodeType !== XMLReader::ELEMENT || strtolower($reader->name) !== 'invoices') {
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

            $row = [];
            foreach ($node->children() as $key => $value) {
                $cleanKey = $this->cleanXmlKey((string) $key);
                $row[$cleanKey] = trim((string) $value);
            }

            if (($row['Account Code'] ?? '') !== '') {
                $rows[] = $row;
            }
        }

        $reader->close();

        return $rows;
    }

    private function cleanXmlKey(string $key): string
    {
        $key = str_replace('_x0020_', ' ', $key);
        $key = str_replace('_x0028_', '(', $key);
        $key = str_replace('_x0029_', ')', $key);

        return str_replace('_x002F_', '/', $key);
    }

    /**
     * @return array<string, array<string, array{b: float, a: float}>>
     */
    private function aggregate(array $rows, string $currentMonth, string $previousMonth): array
    {
        $monthSet = [$currentMonth => 'b', $previousMonth => 'a'];
        $groups = [];

        foreach ($rows as $row) {
            $accountCode = (string) ($row['Account Code'] ?? '');
            $prefix = substr($accountCode, 0, 3);

            $bucket = match ($prefix) {
                self::PREFIX_SALES => 'sales',
                self::PREFIX_DISCOUNT => 'discount',
                self::PREFIX_RETURN => 'return',
                self::PREFIX_HPP => 'hpp',
                default => null,
            };

            if ($bucket === null) {
                continue;
            }

            $voucherDate = trim((string) ($row['Voucher Date'] ?? ''));
            if ($voucherDate === '') {
                continue;
            }

            $voucherCarbon = $this->parseDateSafe($voucherDate);
            if ($voucherCarbon === null) {
                continue;
            }

            $monthKey = $voucherCarbon->format('Y-m');

            if (! isset($monthSet[$monthKey])) {
                continue;
            }

            $groupName = $this->resolveGroup((string) ($row['Account Name'] ?? ''));

            // Akun tanpa kategori produk (mis. Potongan/Retur Barang Lokal) tidak
            // ditampilkan, mengikuti referensi laporan persentase laba kotor.
            if ($groupName === 'LAINNYA') {
                continue;
            }

            if (! isset($groups[$groupName])) {
                $groups[$groupName] = [
                    'sales' => ['b' => 0.0, 'a' => 0.0],
                    'discount' => ['b' => 0.0, 'a' => 0.0],
                    'return' => ['b' => 0.0, 'a' => 0.0],
                    'hpp' => ['b' => 0.0, 'a' => 0.0],
                ];
            }

            $net = (float) ($row['Amount CR'] ?? 0) - (float) ($row['Amount DB'] ?? 0);
            if ($bucket === 'hpp') {
                $net = -$net;
            }

            $groups[$groupName][$bucket][$monthSet[$monthKey]] += $net;
        }

        return $groups;
    }

    private function resolveGroup(string $accountName): string
    {
        $name = strtoupper($accountName);

        if (str_contains($name, 'FURNITURE LIPAT')) {
            return 'FURNITURE LIPAT';
        }

        if (str_contains($name, 'LEMARI')) {
            return 'PL LEMARI';
        }

        if (str_contains($name, 'FURNITURE')) {
            return 'PL FURNITURE';
        }

        if (str_contains($name, 'ENAMEL')) {
            return 'ENAMEL';
        }

        if (str_contains($name, 'HOUSEWARE')) {
            return 'PL HOUSEWARE';
        }

        if (str_contains($name, 'STAINLESS')) {
            return 'STAINLESS';
        }

        if (str_contains($name, 'SAPU')) {
            return 'SAPU';
        }

        return 'LAINNYA';
    }

    private function parseDateSafe(string $date): ?Carbon
    {
        if ($date === '') {
            return null;
        }

        try {
            return Carbon::createFromFormat('d/m/Y', $date);
        } catch (Throwable) {
        }

        try {
            return Carbon::parse($date);
        } catch (Throwable) {
            return null;
        }
    }

    private function computeSelisih(float $b, float $a): float
    {
        if (abs($a) < 0.01) {
            return $b >= 0 ? 100 : -100;
        }

        return round(($b - $a) / $a * 100, 2);
    }
}
