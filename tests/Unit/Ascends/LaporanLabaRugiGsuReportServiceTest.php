<?php

namespace Tests\Unit\Ascends;

use App\Services\Ascends\Shared\GeneralLedger\JournalDetails\LaporanLabaRugiGsuReportService;
use Tests\TestCase;

class LaporanLabaRugiGsuReportServiceTest extends TestCase
{
    public function test_period_falls_back_to_latest_xml_date_when_request_has_no_dates(): void
    {
        $data = (new LaporanLabaRugiGsuReportService)->buildReportDataFromXml($this->xml(), 'test', [
            'company' => 'GSU',
        ]);

        $this->assertSame('Nov-26', $data['bulan_b_label']);
        $this->assertSame('Okt-26', $data['bulan_a_label']);
    }

    public function test_parses_dd_mm_yyyy_end_date(): void
    {
        // 05/11/2026 adalah 5 November (dd/mm/yyyy), bukan 11 Mei.
        $data = (new LaporanLabaRugiGsuReportService)->buildReportDataFromXml($this->xml(), 'test', [
            'EndDate' => '05/11/2026',
        ]);

        $this->assertSame('Nov-26', $data['bulan_b_label']);
        $this->assertSame('Okt-26', $data['bulan_a_label']);
    }

    public function test_calculation_totals_subtract_hpp_expenses_and_tax_like_reference(): void
    {
        $data = (new LaporanLabaRugiGsuReportService)->buildReportDataFromXml($this->xml(), 'test', [
            'Date.EndDate' => '30/11/2026',
        ]);

        $calculations = [];
        foreach ($data['calculations'] as $calc) {
            $calculations[$calc['label']] = $calc;
        }

        $this->assertEqualsWithDelta(600000.0, $calculations['LABA (RUGI) KOTOR']['amount_b'], 0.01);
        $this->assertEqualsWithDelta(480000.0, $calculations['LABA (RUGI) KOTOR']['amount_a'], 0.01);
        $this->assertEqualsWithDelta(600000.0, $calculations['LABA (RUGI) USAHA / OPERASIONAL']['amount_b'], 0.01);
        $this->assertEqualsWithDelta(550000.0, $calculations['LABA (RUGI) BERSIH SETELAH PAJAK']['amount_b'], 0.01);
        $this->assertEqualsWithDelta(440000.0, $calculations['LABA (RUGI) BERSIH SETELAH PAJAK']['amount_a'], 0.01);

        // Referensi: rasio laba kotor di baris Sebelum Pajak, kolom pembanding negatif.
        $this->assertEqualsWithDelta(60.0, $calculations['LABA (RUGI) BERSIH SEBELUM PAJAK']['rasio_b'], 0.01);
        $this->assertEqualsWithDelta(-60.0, $calculations['LABA (RUGI) BERSIH SEBELUM PAJAK']['rasio_a'], 0.01);
        $this->assertNull($calculations['LABA (RUGI) KOTOR']['rasio_b']);
        $this->assertNull($calculations['LABA (RUGI) KOTOR']['selisih']);

        $bebanUmum = null;
        foreach ($data['sections'] as $section) {
            if ($section['akl'] !== 'BEBAN USAHA') {
                continue;
            }

            foreach ($section['akm_groups'] as $group) {
                if ($group['akm'] === 'BEBAN UMUM') {
                    $bebanUmum = $group;
                }
            }
        }

        $this->assertNotNull($bebanUmum);
        $this->assertNotContains('PAJAK', array_column($bebanUmum['items'], 'account_name'));
    }

    private function xml(): string
    {
        $rows = [
            ['411.000.001', 'PENJUALAN', '2026-11-05T00:00:00+07:00', 0, 1000000],
            ['516.000.001', 'HPP PENJUALAN', '2026-11-08T00:00:00+07:00', 400000, 0],
            ['721.000.171', 'PAJAK', '2026-11-09T00:00:00+07:00', 50000, 0],
            ['411.000.001', 'PENJUALAN', '2026-10-05T00:00:00+07:00', 0, 800000],
            ['516.000.001', 'HPP PENJUALAN', '2026-10-08T00:00:00+07:00', 320000, 0],
            ['721.000.171', 'PAJAK', '2026-10-09T00:00:00+07:00', 40000, 0],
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
