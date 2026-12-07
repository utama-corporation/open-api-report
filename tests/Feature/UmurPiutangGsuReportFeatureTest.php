<?php

namespace Tests\Feature;

use App\Services\Ascends\Shared\Finance\ReceivableSummary\UmurPiutangGsuReportService;
use Tests\TestCase;

class UmurPiutangGsuReportFeatureTest extends TestCase
{
    private const XML = <<<'XML'
<NewDataSet>
    <Invoices>
        <Customer_x0020_Name>CUSTOMER SATU</Customer_x0020_Name>
        <_x0030_00-030_x0020_days>1000000</_x0030_00-030_x0020_days>
        <_x0030_31-060_x0020_days>0</_x0030_31-060_x0020_days>
        <_x0030_61-090_x0020_days>50000</_x0030_61-090_x0020_days>
        <_x0030_91-120_x0020_days>0</_x0030_91-120_x0020_days>
        <Over_x0020_120_x0020_days>0</Over_x0020_120_x0020_days>
        <Ending>1050000</Ending>
    </Invoices>
    <Invoices>
        <Customer_x0020_Name>CUSTOMER DUA</Customer_x0020_Name>
        <_x0030_00-030_x0020_days>0</_x0030_00-030_x0020_days>
        <_x0030_31-060_x0020_days>250000</_x0030_31-060_x0020_days>
        <_x0030_61-090_x0020_days>0</_x0030_61-090_x0020_days>
        <_x0030_91-120_x0020_days>0</_x0030_91-120_x0020_days>
        <Over_x0020_120_x0020_days>75000</Over_x0020_120_x0020_days>
        <Ending>325000</Ending>
    </Invoices>
</NewDataSet>
XML;

    public function test_gsu_endpoint_renders_pdf(): void
    {
        $response = $this->post('/api/internal/ascends/gsu/finance/receivable-summary/umur-piutang/pdf', [
            'xml' => self::XML,
            'ReceivableSummaryDate.StartDate' => '2026-11-01',
            'ReceivableSummaryDate.EndDate' => '2026-11-30',
        ]);

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertPdfDisposition($response, 'attachment', 'Receivable Summary - Laporan Umur Piutang (GSU).pdf');
    }

    public function test_gsu_view_uses_reference_columns_and_bucket_totals(): void
    {
        $reportData = (new UmurPiutangGsuReportService)->buildReportDataFromXml(
            self::XML,
            'test',
            ['start_date' => '2026-11-01', 'end_date' => '2026-11-30'],
        );

        $this->assertSame('Dari 01-Nov-26 s/d 30-Nov-26', $reportData['period_label']);

        $byName = array_column($reportData['rows'], null, 'customer_name');
        $this->assertSame(1050000.0, $byName['CUSTOMER SATU']['ending']);
        $this->assertSame(325000.0, $byName['CUSTOMER DUA']['ending']);
        $this->assertSame(1375000.0, $reportData['grand_totals']['ending']);

        $html = view('ascends.shared.finance.receivable_summary.umur_piutang_gsu.pdf', [
            'company' => 'GSU',
            'reportData' => $reportData,
            'generatedAt' => now(),
        ])->render();

        foreach ([
            'Nama Pelanggan',
            '000-030 Hari',
            '031-060 Hari',
            '061-090 Hari',
            '091-120 Hari',
            'Lebih Dari 120 Hari',
            'Ending Balance',
        ] as $header) {
            $this->assertStringContainsString('>'.$header.'</th>', $html);
        }

        $this->assertStringContainsString('CUSTOMER SATU', $html);
        $this->assertStringContainsString('CUSTOMER DUA', $html);
        $this->assertStringContainsString('1,000,000', $html);
        $this->assertStringContainsString('250,000', $html);
        $this->assertStringContainsString('75,000', $html);
        $this->assertStringContainsString('1,375,000', $html);
    }
}
