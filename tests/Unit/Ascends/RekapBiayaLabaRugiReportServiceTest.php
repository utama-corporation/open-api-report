<?php

namespace Tests\Unit\Ascends;

use App\Services\Ascends\Shared\GeneralLedger\JournalDetails\RekapBiayaLabaRugiReportService;
use Tests\TestCase;

class RekapBiayaLabaRugiReportServiceTest extends TestCase
{
    public function test_period_falls_back_to_xml_voucher_dates_when_request_has_no_dates(): void
    {
        $data = (new RekapBiayaLabaRugiReportService)->buildReportDataFromXml($this->xml(), 'test', [
            'company' => 'UC',
        ]);

        $this->assertSame('Dari 05-Okt-26 s/d 05-Nov-26', $data['period_label']);
        $this->assertCount(1, $data['rows']);
        $this->assertSame(300.0, $data['grand_total']);
    }

    public function test_parses_dd_mm_yyyy_period(): void
    {
        $data = (new RekapBiayaLabaRugiReportService)->buildReportDataFromXml($this->xml(), 'test', [
            'Date.StartDate' => '01/10/2026',
            'Date.EndDate' => '30/11/2026',
        ]);

        $this->assertSame('Dari 01-Okt-26 s/d 30-Nov-26', $data['period_label']);
    }

    private function xml(): string
    {
        $rows = [
            ['721.000.001', 'BEBAN GAJI', '2026-10-05T00:00:00+07:00', 100],
            ['721.000.001', 'BEBAN GAJI', '2026-11-05T00:00:00+07:00', 200],
        ];

        $xml = '<NewDataSet>';
        foreach ($rows as [$code, $name, $date, $amount]) {
            $xml .= '<invoices>'
                .'<Account_x0020_Code>'.$code.'</Account_x0020_Code>'
                .'<Account_x0020_Name>'.$name.'</Account_x0020_Name>'
                .'<Voucher_x0020_Date>'.$date.'</Voucher_x0020_Date>'
                .'<Amount>'.$amount.'</Amount>'
                .'</invoices>';
        }
        $xml .= '</NewDataSet>';

        return $xml;
    }
}
