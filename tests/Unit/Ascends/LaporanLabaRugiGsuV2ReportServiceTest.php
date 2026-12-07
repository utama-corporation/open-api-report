<?php

namespace Tests\Unit\Ascends;

use App\Services\Ascends\Shared\GeneralLedger\JournalDetails\LaporanLabaRugiGsuV2ReportService;
use Tests\TestCase;

class LaporanLabaRugiGsuV2ReportServiceTest extends TestCase
{
    public function test_builds_per_product_rows_with_comparison_month(): void
    {
        $rows = [
            ['411.000.001', 'PENJUALAN PL FURNITURE', '2026-11-05T00:00:00+07:00', 0, 1000000],
            ['431.000.001', 'POT. PENJUALAN PL FURNITURE', '2026-11-06T00:00:00+07:00', 100000, 0],
            ['451.000.001', 'RETUR PENJUALAN PL FURNITURE', '2026-11-07T00:00:00+07:00', 50000, 0],
            ['516.000.001', 'HPP PL FURNITURE', '2026-11-08T00:00:00+07:00', 400000, 0],
            ['411.000.002', 'PENJUALAN ENAMEL', '2026-11-09T00:00:00+07:00', 0, 500000],
            ['411.000.001', 'PENJUALAN PL FURNITURE', '2026-10-05T00:00:00+07:00', 0, 800000],
            ['516.000.001', 'HPP PL FURNITURE', '2026-10-08T00:00:00+07:00', 320000, 0],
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

        $data = (new LaporanLabaRugiGsuV2ReportService)->buildReportDataFromXml($xml, 'test', [
            'Date.StartDate' => '01/11/2026',
            'Date.EndDate' => '30/11/2026',
        ]);

        $this->assertSame('Nov-26', $data['bulan_b_label']);
        $this->assertSame('Okt-26', $data['bulan_a_label']);

        $this->assertCount(3, $data['summary']);
        $this->assertSame('TOTAL PENJUALAN', $data['summary'][2]['label']);
        $this->assertSame(1500000.0, $data['summary'][2]['amount_b']);
        $this->assertSame(800000.0, $data['summary'][2]['amount_a']);
        $this->assertSame(87.5, $data['summary'][2]['selisih']);

        $this->assertCount(2, $data['groups']);
        $this->assertSame('PL FURNITURE', $data['groups'][0]['name']);
        $this->assertCount(6, $data['groups'][0]['rows']);

        $rows = $data['groups'][0]['rows'];
        $this->assertSame('PENJUALAN PL FURNITURE', $rows[0]['label']);
        $this->assertSame(1000000.0, $rows[0]['amount_b']);
        $this->assertSame(800000.0, $rows[0]['amount_a']);
        $this->assertSame(66.67, $rows[0]['rasio_b']);
        $this->assertSame(100.0, $rows[0]['rasio_a']);

        $this->assertSame(-100000.0, $rows[1]['amount_b']);
        $this->assertSame(-10.0, $rows[1]['rasio_b']);

        $this->assertSame(850000.0, $rows[3]['amount_b']);
        $this->assertNull($rows[3]['rasio_b']);

        $this->assertSame(400000.0, $rows[4]['amount_b']);
        $this->assertSame(47.06, $rows[4]['rasio_b']);

        $this->assertSame(450000.0, $rows[5]['amount_b']);
        $this->assertSame(52.94, $rows[5]['rasio_b']);
        $this->assertSame(480000.0, $rows[5]['amount_a']);
        $this->assertTrue($rows[5]['is_total']);
    }
}
