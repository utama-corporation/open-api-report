<?php

namespace Tests\Feature;

use App\Services\Ascends\Shared\Finance\PayableSummary\SaldoHutangRuReportService;
use Tests\TestCase;

class SaldoHutangGsuReportFeatureTest extends TestCase
{
    private const XML = <<<'XML'
<NewDataSet>
    <Invoices>
        <Supplier_x0020_Code>2.2.2.0.0.A079</Supplier_x0020_Code>
        <Supplier_x0020_Name>CUSTOMER SATU</Supplier_x0020_Name>
        <Opening>4150000</Opening>
        <APPurchase>1000000</APPurchase>
        <APNote>50000</APNote>
        <Payment>700000</Payment>
        <Ending>4500000</Ending>
    </Invoices>
    <Invoices>
        <Supplier_x0020_Code>2.2.2.0.0.A030</Supplier_x0020_Code>
        <Supplier_x0020_Name>CUSTOMER DUA</Supplier_x0020_Name>
        <Opening>5894000</Opening>
        <APPurchase>0</APPurchase>
        <APNote>0</APNote>
        <Payment>5894000</Payment>
        <Ending>0</Ending>
    </Invoices>
    <Invoices>
        <Supplier_x0020_Code>2.2.1.0.0.U010</Supplier_x0020_Code>
        <Supplier_x0020_Name>UTAMA CORP ( FEE PEMBELIAN )</Supplier_x0020_Name>
        <Opening>224908623.79</Opening>
        <APPurchase>0</APPurchase>
        <APNote>0</APNote>
        <Payment>17404322.23</Payment>
        <Ending>233626769.44</Ending>
    </Invoices>
</NewDataSet>
XML;

    public function test_gsu_endpoint_renders_pdf(): void
    {
        $response = $this->post('/api/internal/ascends/gsu/finance/payable-summary/saldo-hutang/pdf', [
            'xml' => self::XML,
            'PayableSummaryDate.StartDate' => '2026-06-01',
            'PayableSummaryDate.EndDate' => '2026-06-30',
        ]);

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertPdfDisposition($response, 'attachment', 'Payable Summary - Laporan Saldo Hutang (GSU).pdf');
    }

    public function test_gsu_view_labels_second_column_as_customer(): void
    {
        $reportData = (new SaldoHutangRuReportService)->buildReportDataFromXml(
            self::XML,
            'test',
            ['start_date' => '2026-06-01', 'end_date' => '2026-06-30'],
        );

        $html = view('ascends.shared.finance.payable_summary.saldo_hutang_gsu.pdf', [
            'company' => 'GSU',
            'reportData' => $reportData,
            'generatedAt' => now(),
        ])->render();

        $this->assertStringContainsString('>Customer</th>', $html);
        $this->assertStringNotContainsString('>Supplier</th>', $html);
        $this->assertStringContainsString('CUSTOMER SATU', $html);
        $this->assertStringContainsString('CUSTOMER DUA', $html);
        $this->assertStringNotContainsString('UTAMA CORP ( FEE PEMBELIAN )', $html);
        $this->assertStringContainsString('10,044,000', $html);
        $this->assertStringNotContainsString('234,952,623', $html);
        $this->assertStringContainsString('Dari 01-Jun-26 s/d 30-Jun-26', $html);
    }
}
