<?php

namespace App\Services\Ascends\Shared\GeneralLedger\JournalDetails;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Versi tanpa XML: data GL diambil langsung dari database company
 * (AS_GSU/AS_RU/AS_UC) supaya client Ascend tidak perlu menyusun
 * payload XML yang besar.
 */
class LaporanLabaRugiGsuV2DbReportService
{
    private const COMPANY_DATABASES = [
        'gsu' => 'AS_GSU',
        'ru' => 'AS_RU',
        'uc' => 'AS_UC',
    ];

    public function __construct(private readonly LaporanLabaRugiGsuV2ReportService $builder) {}

    public function buildReportData(string $company, string $startDate, string $endDate): array
    {
        $database = self::COMPANY_DATABASES[strtolower(trim($company))] ?? null;

        if ($database === null) {
            throw new RuntimeException("Company tidak dikenal: {$company}");
        }

        $start = $this->parseDateSafe($startDate);
        $end = $this->parseDateSafe($endDate) ?? $start?->copy()->endOfMonth();

        if ($start === null && $end === null) {
            $end = $this->latestVoucherDate($database) ?? now();
            $start = $end->copy()->startOfMonth();
        }

        $bulanB = $end->copy()->startOfMonth();
        $bulanA = $bulanB->copy()->subMonthNoOverflow()->startOfMonth();
        $queryStart = $bulanA->copy()->startOfMonth();
        $queryEnd = $bulanB->copy()->endOfMonth();

        $rows = DB::connection('sqlsrv')->select(
            "SELECT a.AccountCode AS account_code, a.AccountName AS account_name,
                    h.VoucherDate AS voucher_date, d.Amount AS amount
             FROM {$database}.dbo.AC_JournalDetails d
             JOIN {$database}.dbo.AC_JournalHeader h ON h.VoucherID = d.VoucherID
             JOIN {$database}.dbo.AC_Accounts a ON a.AccountID = d.AccountID
             WHERE h.VoucherDate >= ? AND h.VoucherDate <= ?
               AND LEFT(a.AccountCode, 3) IN ('411', '431', '451', '516')",
            [$queryStart->toDateTimeString(), $queryEnd->toDateTimeString()]
        );

        $normalized = [];
        foreach ($rows as $row) {
            $amount = (float) $row->amount;

            // Amount di GL: positif = debit, negatif = kredit.
            $normalized[] = [
                'Account Code' => (string) $row->account_code,
                'Account Name' => (string) $row->account_name,
                'Voucher Date' => Carbon::parse($row->voucher_date)->toDateTimeString(),
                'Amount DB' => $amount > 0 ? (string) $amount : '0',
                'Amount CR' => $amount < 0 ? (string) (-$amount) : '0',
            ];
        }

        if ($normalized === []) {
            throw new RuntimeException('Tidak ada data untuk periode yang dipilih.');
        }

        $effectiveStart = $startDate !== '' ? $startDate : ($start?->format('d/m/Y') ?? '');
        $effectiveEnd = $endDate !== '' ? $endDate : $end->format('d/m/Y');

        $periodLabel = null;
        if ($start !== null) {
            $periodLabel = 'Dari '.$start->locale('id')->isoFormat('DD-MMM-YY')
                .' s/d '.$end->locale('id')->isoFormat('DD-MMM-YY');
        }

        return $this->builder->buildReportDataFromRows($normalized, $effectiveStart, $effectiveEnd, $periodLabel);
    }

    private function latestVoucherDate(string $database): ?Carbon
    {
        $row = DB::connection('sqlsrv')->selectOne(
            "SELECT MAX(h.VoucherDate) AS latest
             FROM {$database}.dbo.AC_JournalDetails d
             JOIN {$database}.dbo.AC_JournalHeader h ON h.VoucherID = d.VoucherID
             JOIN {$database}.dbo.AC_Accounts a ON a.AccountID = d.AccountID
             WHERE LEFT(a.AccountCode, 3) IN ('411', '431', '451', '516')"
        );

        if ($row === null || $row->latest === null) {
            return null;
        }

        return Carbon::parse($row->latest);
    }

    private function parseDateSafe(string $date): ?Carbon
    {
        if (trim($date) === '') {
            return null;
        }

        try {
            return Carbon::createFromFormat('d/m/Y', trim($date));
        } catch (Throwable) {
        }

        try {
            return Carbon::parse($date);
        } catch (Throwable) {
            return null;
        }
    }
}
