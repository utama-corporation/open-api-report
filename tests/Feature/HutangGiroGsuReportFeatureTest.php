<?php

namespace Tests\Feature;

use App\Services\Ascends\Shared\Finance\OutstandingPayableCheck\HutangGiroRuReportService;
use Tests\TestCase;

class HutangGiroGsuReportFeatureTest extends TestCase
{
    private const XML = <<<'XML'
<NewDataSet>
    <Invoices>
        <Supplier_x0020_Name>CUSTOMER SATU</Supplier_x0020_Name>
        <Voucher_x0020_Date>2026-11-17T00:00:00+07:00</Voucher_x0020_Date>
        <Check_x0020_Due_x0020_Date>2026-11-26T00:00:00+07:00</Check_x0020_Due_x0020_Date>
        <Check_x0020_Number>ED 880012</Check_x0020_Number>
        <Net_x0020_Total>1654981</Net_x0020_Total>
    </Invoices>
    <Invoices>
        <Supplier_x0020_Name>CUSTOMER DUA</Supplier_x0020_Name>
        <Voucher_x0020_Date>2026-11-17T00:00:00+07:00</Voucher_x0020_Date>
        <Check_x0020_Due_x0020_Date>2026-12-28T00:00:00+07:00</Check_x0020_Due_x0020_Date>
        <Check_x0020_Number>ED 879981</Check_x0020_Number>
        <Net_x0020_Total>4508820</Net_x0020_Total>
    </Invoices>
</NewDataSet>
XML;

    public function test_gsu_endpoint_renders_pdf(): void
    {
        $response = $this->post('/api/internal/ascends/gsu/finance/outstanding-payable-check/hutang-giro/pdf', [
            'xml' => self::XML,
            'PerDate' => '2026-12-07',
        ]);

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertPdfDisposition($response, 'attachment', 'Outstanding Payable Check - Laporan Hutang Giro (GSU).pdf');
    }

    public function test_gsu_view_labels_second_column_as_customer(): void
    {
        $reportData = (new HutangGiroRuReportService)->buildReportDataFromXml(
            self::XML,
            'test',
            ['per_date' => '2026-12-07'],
        );

        $html = view('ascends.shared.finance.outstanding_payable_check.hutang_giro_gsu.pdf', [
            'company' => 'GSU',
            'reportData' => $reportData,
            'generatedAt' => now(),
        ])->render();

        $this->assertStringContainsString('Nama Customer</th>', $html);
        $this->assertStringNotContainsString('Nama Supplier</th>', $html);
        $this->assertStringContainsString('CUSTOMER SATU', $html);
        $this->assertStringContainsString('CUSTOMER DUA', $html);
        $this->assertStringContainsString('6,163,801.00', $html);
        $this->assertStringContainsString('Per Tanggal : 07-Des-26', $html);
    }

    public function test_gsu_uses_date_range_when_provided(): void
    {
        $reportData = (new HutangGiroRuReportService)->buildReportDataFromXml(
            self::XML,
            'test',
            ['start_date' => '2026-12-01', 'end_date' => '2026-12-07'],
        );

        $this->assertSame('Dari 01-Des-26 s/d 07-Des-26', $reportData['period_label']);
    }
}
