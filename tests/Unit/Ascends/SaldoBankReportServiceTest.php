<?php

namespace Tests\Unit\Ascends;

use App\Services\Ascends\Shared\GeneralLedger\TrialBalance\SaldoBankReportService;
use Tests\TestCase;

class SaldoBankReportServiceTest extends TestCase
{
    public function test_period_uses_date_from_xml_when_request_has_no_date(): void
    {
        $data = (new SaldoBankReportService)->buildReportDataFromXml($this->xml(), 'test', [
            'company' => 'UC',
        ]);

        $this->assertSame('Per Tanggal 30-Nov-26', $data['period_label']);
        $this->assertCount(1, $data['items']);
        $this->assertEquals(100.0, $data['grand_total']);
    }

    public function test_parses_dd_mm_yyyy_date_filter(): void
    {
        $data = (new SaldoBankReportService)->buildReportDataFromXml($this->xml(), 'test', [
            'DateEnd' => '30/11/2026',
        ]);

        $this->assertSame('Per Tanggal 30-Nov-26', $data['period_label']);
    }

    private function xml(): string
    {
        return '<NewDataSet><Table1>'
            .'<AccountCode1>111.102.001</AccountCode1>'
            .'<AccountName1>BANK BCA</AccountName1>'
            .'<Ending>100</Ending>'
            .'<DateEnd>2026-11-30T00:00:00+07:00</DateEnd>'
            .'</Table1></NewDataSet>';
    }
}
