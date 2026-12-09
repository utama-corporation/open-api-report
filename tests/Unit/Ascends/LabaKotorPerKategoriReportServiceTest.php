<?php

namespace Tests\Unit\Ascends;

use App\Services\Ascends\Shared\GeneralLedger\JournalDetails\LabaKotorPerKategoriReportService;
use Tests\TestCase;

class LabaKotorPerKategoriReportServiceTest extends TestCase
{
    public function test_period_falls_back_to_latest_xml_month_when_request_has_no_dates(): void
    {
        $data = (new LabaKotorPerKategoriReportService)->buildReportDataFromXml($this->xml(), 'test', [
            'company' => 'RU',
        ]);

        $this->assertSame('Dari 01-Nov-26 s/d 30-Nov-26', $data['period_label']);
        $this->assertSame('Nov - 2026', $data['current_month']);
        $this->assertSame('Oct - 2026', $data['previous_month']);
        $this->assertSame('O', $data['groups'][0]['name']);
        $this->assertSame(600.0, $data['grand_current']);
        $this->assertSame(500.0, $data['grand_previous']);
        $this->assertSame(60.0, $data['groups'][0]['current_rasio']);
        $this->assertSame(62.5, $data['groups'][0]['previous_rasio']);
        $this->assertSame(20.0, $data['groups'][0]['beda']);
    }

    public function test_parses_dd_mm_yyyy_end_date(): void
    {
        $data = (new LabaKotorPerKategoriReportService)->buildReportDataFromXml($this->xml(), 'test', [
            'Date.EndDate' => '30/11/2026',
        ]);

        $this->assertSame('Nov - 2026', $data['current_month']);
        $this->assertSame('Oct - 2026', $data['previous_month']);
    }

    private function xml(): string
    {
        $rows = [
            ['411.000.001', 'PENJUALAN LOKAL KAYU LAT', '2026-10-05T00:00:00+07:00', 0, 800],
            ['516.000.001', 'HARGA POKOK PENJUALAN', '2026-10-06T00:00:00+07:00', 300, 0],
            ['411.000.001', 'PENJUALAN LOKAL KAYU LAT', '2026-11-05T00:00:00+07:00', 0, 1000],
            ['516.000.001', 'HARGA POKOK PENJUALAN', '2026-11-06T00:00:00+07:00', 400, 0],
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
