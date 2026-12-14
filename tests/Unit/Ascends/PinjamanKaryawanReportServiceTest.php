<?php

namespace Tests\Unit\Ascends;

use App\Services\Ascends\Shared\GeneralLedger\JournalDetails\PinjamanKaryawanReportService;
use Tests\TestCase;

class PinjamanKaryawanReportServiceTest extends TestCase
{
    public function test_period_falls_back_to_xml_voucher_dates_when_request_has_no_dates(): void
    {
        $data = (new PinjamanKaryawanReportService)->buildReportDataFromXml($this->xml(), 'test', [
            'company' => 'UC',
        ]);

        $this->assertSame('Dari 05-Okt-26 s/d 05-Nov-26', $data['period_label']);
        $this->assertSame(300.0, $data['grand_total_db']);
        $this->assertSame(0.0, $data['grand_total_cr']);
    }

    public function test_parses_dd_mm_yyyy_period(): void
    {
        $data = (new PinjamanKaryawanReportService)->buildReportDataFromXml($this->xml(), 'test', [
            'company' => 'UC',
            'Date.StartDate' => '01/10/2026',
            'Date.EndDate' => '30/11/2026',
        ]);

        $this->assertSame('Dari 01-Okt-26 s/d 30-Nov-26', $data['period_label']);
    }

    public function test_returns_empty_report_when_no_accounts_match(): void
    {
        $xml = '<NewDataSet><invoices>'
            .'<Account_x0020_Code>411.000.001</Account_x0020_Code>'
            .'<Account_x0020_Name>PENJUALAN</Account_x0020_Name>'
            .'<Voucher_x0020_Date>2026-10-05T00:00:00+07:00</Voucher_x0020_Date>'
            .'<Amount_x0020_DB>100</Amount_x0020_DB>'
            .'<Amount_x0020_CR>0</Amount_x0020_CR>'
            .'</invoices></NewDataSet>';

        $data = (new PinjamanKaryawanReportService)->buildReportDataFromXml($xml, 'test', [
            'company' => 'UC',
        ]);

        $this->assertSame([], $data['accounts']);
        $this->assertEquals(0.0, $data['grand_total_db']);
        $this->assertSame('Dari 05-Okt-26 s/d 05-Okt-26', $data['period_label']);
    }

    private function xml(): string
    {
        $rows = [
            ['112.100.3A1', 'PINJAMAN KARYAWAN', '2026-10-05T00:00:00+07:00', 100, 0],
            ['112.100.3A1', 'PINJAMAN KARYAWAN', '2026-11-05T00:00:00+07:00', 200, 0],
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
