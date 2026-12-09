<?php

namespace App\Services\Ascends\Shared\GeneralLedger\JournalDetails;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Versi tanpa XML untuk Laporan Laba Rugi GSU: data GL diambil langsung dari
 * database AS_GSU (tabel yang sama dengan endpoint DB V2), sedangkan periode
 * tetap boleh berasal dari XML/parameter request.
 */
class LaporanLabaRugiGsuDbReportService
{
    private const COMPANY_DATABASES = [
        'gsu' => 'AS_GSU',
    ];

    private const ACCOUNT_PREFIXES = "('411','412','421','431','451','516','611','621','622','641','642','711','712','721','800','900')";

    public function __construct(private readonly LaporanLabaRugiGsuReportService $builder) {}

    public function buildReportData(string $company, string $startDate, string $endDate): array
    {
        $database = self::COMPANY_DATABASES[strtolower(trim($company))] ?? null;

        if ($database === null) {
            throw new RuntimeException("Company tidak dikenal: {$company}");
        }

        $end = $this->parseDateSafe($endDate) ?? $this->parseDateSafe($startDate);

        if ($end === null) {
            $end = $this->latestVoucherDate($database) ?? now();
        }

        $bulanB = $end->copy()->startOfMonth();
        $bulanA = $bulanB->copy()->subMonthNoOverflow()->startOfMonth();

        $rows = DB::connection('sqlsrv')->select(
            "SELECT a.AccountCode AS account_code, a.AccountName AS account_name,
                    h.VoucherDate AS voucher_date, d.Amount AS amount
             FROM {$database}.dbo.AC_JournalDetails d
             JOIN {$database}.dbo.AC_JournalHeader h ON h.VoucherID = d.VoucherID
             JOIN {$database}.dbo.AC_Accounts a ON a.AccountID = d.AccountID
             WHERE h.VoucherDate >= ? AND h.VoucherDate <= ?
               AND LEFT(a.AccountCode, 3) IN ".self::ACCOUNT_PREFIXES,
            [$bulanA->toDateTimeString(), $bulanB->copy()->endOfMonth()->toDateTimeString()]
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

        return $this->builder->buildReportDataFromRows($normalized, [
            'Date.StartDate' => $bulanA->format('d/m/Y'),
            'Date.EndDate' => $end->format('d/m/Y'),
        ]);
    }

    private function latestVoucherDate(string $database): ?Carbon
    {
        $row = DB::connection('sqlsrv')->selectOne(
            "SELECT MAX(h.VoucherDate) AS latest
             FROM {$database}.dbo.AC_JournalDetails d
             JOIN {$database}.dbo.AC_JournalHeader h ON h.VoucherID = d.VoucherID
             JOIN {$database}.dbo.AC_Accounts a ON a.AccountID = d.AccountID
             WHERE LEFT(a.AccountCode, 3) IN ".self::ACCOUNT_PREFIXES
        );

        if ($row === null || $row->latest === null) {
            return null;
        }

        return Carbon::parse($row->latest);
    }

    private function parseDateSafe(string $date): ?Carbon
    {
        $date = trim($date);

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
}
