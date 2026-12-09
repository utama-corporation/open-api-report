<?php

namespace Tests\Unit\Ascends;

use App\Services\Ascends\Shared\GeneralLedger\JournalDetails\LaporanLabaRugiGsuDbReportService;
use App\Services\Ascends\Shared\GeneralLedger\JournalDetails\LaporanLabaRugiGsuReportService;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class LaporanLabaRugiGsuDbReportServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_loads_two_months_from_gsu_database_using_the_requested_end_month(): void
    {
        $connection = Mockery::mock();

        $connection->shouldReceive('select')
            ->once()
            ->withArgs(function (string $query, array $bindings): bool {
                $this->assertStringContainsString('AS_GSU.dbo.AC_JournalDetails', $query);
                $this->assertStringContainsString('LEFT(a.AccountCode, 3) IN', $query);
                $this->assertSame(['2026-10-01 00:00:00', '2026-11-30 23:59:59'], $bindings);

                return true;
            })
            ->andReturn([
                (object) ['account_code' => '411.000.001', 'account_name' => 'PENJUALAN', 'voucher_date' => '2026-11-05 00:00:00', 'amount' => -1000000],
                (object) ['account_code' => '516.000.001', 'account_name' => 'HPP PENJUALAN', 'voucher_date' => '2026-11-08 00:00:00', 'amount' => 400000],
                (object) ['account_code' => '411.000.001', 'account_name' => 'PENJUALAN', 'voucher_date' => '2026-10-05 00:00:00', 'amount' => -800000],
                (object) ['account_code' => '516.000.001', 'account_name' => 'HPP PENJUALAN', 'voucher_date' => '2026-10-08 00:00:00', 'amount' => 320000],
            ]);

        DB::shouldReceive('connection')->once()->with('sqlsrv')->andReturn($connection);

        $data = (new LaporanLabaRugiGsuDbReportService(new LaporanLabaRugiGsuReportService))
            ->buildReportData('gsu', '01/11/2026', '30/11/2026');

        $this->assertSame('Nov-26', $data['bulan_b_label']);
        $this->assertSame('Okt-26', $data['bulan_a_label']);
        $this->assertSame('Dari 01-Nov-26 s/d 30-Nov-26', $data['period_label']);
    }
}
