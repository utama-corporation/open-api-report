<?php

namespace Tests\Unit\Ascends;

use App\Services\Ascends\Shared\GeneralLedger\TrialBalance\HutangLainnyaReportService;
use Tests\TestCase;

class HutangLainnyaReportServiceTest extends TestCase
{
    public function test_period_uses_ascends_date_parameter_names(): void
    {
        $data = (new HutangLainnyaReportService)->buildReportDataFromXml($this->xml(), 'test', [
            'Date.StartDate' => '2026-01-01',
            'Date.EndDate' => '2026-01-31',
        ]);

        $this->assertSame('Dari 01-Jan-26 s/d 31-Jan-26', $data['period_label']);
    }

    public function test_period_still_reads_legacy_date_keys(): void
    {
        $data = (new HutangLainnyaReportService)->buildReportDataFromXml($this->xml(), 'test', [
            'DateStart' => '2026-01-01',
            'DateEnd' => '2026-01-31',
        ]);

        $this->assertSame('Dari 01-Jan-26 s/d 31-Jan-26', $data['period_label']);
    }

    public function test_period_falls_back_to_dates_in_xml(): void
    {
        $data = (new HutangLainnyaReportService)->buildReportDataFromXml($this->xmlWithDates(), 'test', []);

        $this->assertSame('Dari 01-Des-26 s/d 07-Des-26', $data['period_label']);
    }

    private function xmlWithDates(): string
    {
        return '<NewDataSet><Table1>'
            .'<AccountCode1>211.300.006</AccountCode1>'
            .'<AccountName1>HUTANG LAIN-LAIN</AccountName1>'
            .'<Beginning>1000</Beginning>'
            .'<Ending>1050</Ending>'
            .'<DateStart>01/12/2026</DateStart>'
            .'<DateEnd>07/12/2026</DateEnd>'
            .'</Table1></NewDataSet>';
    }

    private function xml(): string
    {
        return '<NewDataSet><Table1>'
            .'<AccountCode1>211.300.006</AccountCode1>'
            .'<AccountName1>HUTANG LAIN-LAIN</AccountName1>'
            .'<Beginning>1000</Beginning>'
            .'<Ending>1050</Ending>'
            .'</Table1></NewDataSet>';
    }
}
