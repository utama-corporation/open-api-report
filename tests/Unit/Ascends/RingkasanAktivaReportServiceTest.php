<?php

namespace Tests\Unit\Ascends;

use App\Services\Ascends\Shared\GeneralLedger\JournalDetails\RingkasanAktivaReportService;
use Tests\TestCase;

class RingkasanAktivaReportServiceTest extends TestCase
{
    public function test_returns_empty_report_instead_of_throwing_when_no_account_matches(): void
    {
        $data = (new RingkasanAktivaReportService)->buildReportDataFromXml($this->xml(), 'test', [
            'Date.StartDate' => '01/10/2026',
            'Date.EndDate' => '30/11/2026',
        ]);

        $this->assertSame([], $data['groups']);
        $this->assertSame([], $data['summary']);
        $this->assertEquals(0.0, $data['grand_total']);
        $this->assertSame('Dari 01-Okt-26 s/d 30-Nov-26', $data['period_label']);
    }

    public function test_period_falls_back_to_xml_voucher_dates_when_request_has_no_dates(): void
    {
        $data = (new RingkasanAktivaReportService)->buildReportDataFromXml($this->xml(), 'test', [
            'company' => 'RU',
        ]);

        $this->assertSame('Dari 05-Okt-26 s/d 05-Nov-26', $data['period_label']);
    }

    private function xml(): string
    {
        $rows = [
            ['411.000.001', 'PENJUALAN', '2026-10-05T00:00:00+07:00', 0, 800000],
            ['411.000.001', 'PENJUALAN', '2026-11-05T00:00:00+07:00', 0, 1000000],
        ];

        $xml = '<NewDataSet>';
        foreach ($rows as [$code, $name, $date, $db, $cr]) {
            $xml .= '<invoices>'
                .'<Account_x0020_Code>'.$code.'</Account_x0020_Code>'
                .'<Account_x0020_Name>'.$name.'</Account_x0020_Name>'
                .'<Voucher_x0020_Date>'.$date.'</Voucher_x0020_Date>'
                .'<Amount_x0020_DB>'.$db.'</Amount_x0020_DB>'
                .'<Amount_x0020_CR>'.$cr.'</Amount_x0020_CR>'
                .'</invoices>';
        }
        $xml .= '</NewDataSet>';

        return $xml;
    }
}
