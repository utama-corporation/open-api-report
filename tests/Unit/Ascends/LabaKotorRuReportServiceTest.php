<?php

namespace Tests\Unit\Ascends;

use App\Services\Ascends\Shared\GeneralLedger\JournalDetails\LabaKotorRuReportService;
use Tests\TestCase;

class LabaKotorRuReportServiceTest extends TestCase
{
    public function test_period_falls_back_to_latest_xml_month_when_request_has_no_dates(): void
    {
        $data = (new LabaKotorRuReportService)->buildReportDataFromXml($this->xml(), 'test', [
            'company' => 'RU',
        ]);

        $this->assertSame('Dari 01-Nov-26 s/d 30-Nov-26', $data['period_label']);
        $this->assertSame('Nov-2026', $data['bulan_b_label']);
        $this->assertSame('Okt-2026', $data['bulan_a_label']);
        $this->assertSame(1000.0, $data['grand_total_b']);
        $this->assertSame(800.0, $data['grand_total_a']);
    }

    public function test_parses_dd_mm_yyyy_start_date(): void
    {
        // 01/10/2026 = 1 Oktober, sehingga bulan B = November.
        $data = (new LabaKotorRuReportService)->buildReportDataFromXml($this->xml(), 'test', [
            'Date.StartDate' => '01/10/2026',
        ]);

        $this->assertSame('Nov-2026', $data['bulan_b_label']);
        $this->assertSame('Okt-2026', $data['bulan_a_label']);
    }

    public function test_same_account_name_items_are_summed_not_overwritten(): void
    {
        $data = (new LabaKotorRuReportService)->buildReportDataFromXml($this->buildXml([
            ['411.000.001', 'PENJUALAN EXPOR JABON BJ', '2026-10-05T00:00:00+07:00', 0, 800],
            ['411.000.001', 'PENJUALAN EXPOR JABON BJ', '2026-11-05T00:00:00+07:00', 0, 1000],
            ['111.400.901', 'JABON BJ', '2026-10-06T00:00:00+07:00', 0, 200],
            ['111.400.901', 'JABON BJ', '2026-11-06T00:00:00+07:00', 0, 300],
            ['111.400.902', 'JABON BJ', '2026-10-07T00:00:00+07:00', 0, 100],
            ['111.400.902', 'JABON BJ', '2026-11-07T00:00:00+07:00', 0, 200],
        ]), 'test', ['company' => 'RU']);

        $group = $data['groups'][0];

        $this->assertCount(1, $group['hpp_items']);
        $this->assertSame(500.0, $group['hpp_items'][0]['amount_b']);
        $this->assertSame(300.0, $group['hpp_items'][0]['amount_a']);
        $this->assertSame(500.0, $group['amount_b']);
        $this->assertSame(500.0, $group['amount_a']);
    }

    private function xml(): string
    {
        return $this->buildXml([
            ['411.000.001', 'PENJUALAN EXPOR JABON BJ', '2026-10-05T00:00:00+07:00', 0, 800],
            ['411.000.001', 'PENJUALAN EXPOR JABON BJ', '2026-11-05T00:00:00+07:00', 0, 1000],
        ]);
    }

    private function buildXml(array $rows): string
    {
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
