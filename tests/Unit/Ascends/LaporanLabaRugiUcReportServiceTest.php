<?php

namespace Tests\Unit\Ascends;

use App\Services\Ascends\Shared\GeneralLedger\JournalDetails\LaporanLabaRugiUcReportService;
use Tests\TestCase;

class LaporanLabaRugiUcReportServiceTest extends TestCase
{
    public function test_period_falls_back_to_latest_xml_date_when_request_has_no_dates(): void
    {
        $data = (new LaporanLabaRugiUcReportService)->buildReportDataFromXml($this->xml(), 'test', [
            'company' => 'UC',
        ]);

        $this->assertSame('Nov-26', $data['bulan_b_label']);
        $this->assertSame('Okt-26', $data['bulan_a_label']);
    }

    public function test_parses_dd_mm_yyyy_end_date(): void
    {
        // 05/11/2026 adalah 5 November (dd/mm/yyyy), bukan 11 Mei.
        $data = (new LaporanLabaRugiUcReportService)->buildReportDataFromXml($this->xml(), 'test', [
            'EndDate' => '05/11/2026',
        ]);

        $this->assertSame('Nov-26', $data['bulan_b_label']);
        $this->assertSame('Okt-26', $data['bulan_a_label']);
    }

    private function xml(): string
    {
        $rows = [
            ['411.000.001', 'PENDAPATAN JASA PEMBELIAN', '2026-11-05T00:00:00+07:00', 0, 1000000],
            ['711.000.001', 'BEBAN UMUM', '2026-11-08T00:00:00+07:00', 400000, 0],
            ['411.000.001', 'PENDAPATAN JASA PEMBELIAN', '2026-10-05T00:00:00+07:00', 0, 800000],
            ['711.000.001', 'BEBAN UMUM', '2026-10-08T00:00:00+07:00', 320000, 0],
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
