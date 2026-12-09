<?php

namespace Tests\Unit\Ascends;

use App\Services\Ascends\Shared\GeneralLedger\JournalDetails\PendapatanDanBiayaLainReportService;
use Tests\TestCase;

class PendapatanDanBiayaLainReportServiceTest extends TestCase
{
    public function test_period_falls_back_to_xml_voucher_dates_and_keeps_debit_positive(): void
    {
        $data = (new PendapatanDanBiayaLainReportService)->buildReportDataFromXml($this->xml(), 'test', [
            'company' => 'UC',
        ]);

        $this->assertSame('Dari 05-Okt-26 s/d 05-Nov-26', $data['period_label']);
        $this->assertSame(250.0, $data['grand_total_db']);
        $this->assertSame(100.0, $data['grand_total_cr']);
        $this->assertSame(-150.0, $data['grand_total']);
    }

    public function test_parses_dd_mm_yyyy_period(): void
    {
        $data = (new PendapatanDanBiayaLainReportService)->buildReportDataFromXml($this->xml(), 'test', [
            'company' => 'UC',
            'Date.StartDate' => '01/10/2026',
            'Date.EndDate' => '30/11/2026',
        ]);

        $this->assertSame('Dari 01-Okt-26 s/d 30-Nov-26', $data['period_label']);
    }

    private function xml(): string
    {
        $rows = [
            ['800.000.001', 'PENDAPATAN LAIN-LAIN', '2026-10-05T00:00:00+07:00', 0, 100],
            ['900.000.001', 'BIAYA LAIN-LAIN', '2026-11-05T00:00:00+07:00', 250, 0],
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
