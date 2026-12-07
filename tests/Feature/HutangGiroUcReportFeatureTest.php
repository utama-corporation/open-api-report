<?php

namespace Tests\Feature;

use App\Services\Ascends\Shared\Finance\OutstandingPayableCheck\HutangGiroRuReportService;
use Tests\TestCase;

class HutangGiroUcReportFeatureTest extends TestCase
{
    private const XML = <<<'XML'
<NewDataSet>
    <Invoices>
        <Supplier_x0020_Name>CUSTOMER SATU</Supplier_x0020_Name>
        <Currency>IDR</Currency>
        <Source_x0020_Bank_x0020_Name>BANK BCA SAMSURI</Source_x0020_Bank_x0020_Name>
        <Voucher_x0020_Date>2026-11-25T00:00:00+07:00</Voucher_x0020_Date>
        <Check_x0020_Due_x0020_Date>2026-11-30T00:00:00+07:00</Check_x0020_Due_x0020_Date>
        <Type>Payable</Type>
        <Check_x0020_Number>ED 518620</Check_x0020_Number>
        <Remarks>UC : PELUNASAN A/P CUSTOMER SATU</Remarks>
        <Net_x0020_Total>2347500</Net_x0020_Total>
    </Invoices>
    <Invoices>
        <Supplier_x0020_Name>CUSTOMER DUA</Supplier_x0020_Name>
        <Currency>IDR</Currency>
        <Source_x0020_Bank_x0020_Name>BANK BCA SAMSURI</Source_x0020_Bank_x0020_Name>
        <Voucher_x0020_Date>2026-10-21T00:00:00+07:00</Voucher_x0020_Date>
        <Check_x0020_Due_x0020_Date>2026-10-26T00:00:00+07:00</Check_x0020_Due_x0020_Date>
        <Type>Payable</Type>
        <Check_x0020_Number>ED 518607</Check_x0020_Number>
        <Remarks>UC : PELUNASAN A/P CUSTOMER DUA</Remarks>
        <Net_x0020_Total>701500</Net_x0020_Total>
    </Invoices>
</NewDataSet>
XML;

    public function test_uc_endpoint_renders_pdf(): void
    {
        $response = $this->post('/api/internal/ascends/uc/finance/outstanding-payable-check/hutang-giro/pdf', [
            'xml' => self::XML,
            'PerDate' => '2026-12-07',
        ]);

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertPdfDisposition($response, 'attachment', 'Outstanding Payable Check - Laporan Hutang Giro (UC).pdf');
    }

    public function test_uc_view_uses_reference_columns(): void
    {
        $reportData = (new HutangGiroRuReportService)->buildReportDataFromXml(
            self::XML,
            'test',
            ['per_date' => '2026-12-07'],
        );

        $html = view('ascends.shared.finance.outstanding_payable_check.hutang_giro_uc.pdf', [
            'company' => 'UC',
            'reportData' => $reportData,
            'generatedAt' => now(),
        ])->render();

        foreach ([
            'Mata Uang',
            'Nama Akun Bank',
            'Type',
            'No. Cek',
            'Tgl Cek',
            'Tgl Transaksi',
            'Supplier',
            'Keterangan',
            'Net Total',
        ] as $header) {
            $this->assertStringContainsString('>'.$header.'</th>', $html);
        }

        $this->assertStringNotContainsString('Nama Customer</th>', $html);
        $this->assertStringContainsString('IDR', $html);
        $this->assertStringContainsString('BANK BCA SAMSURI', $html);
        $this->assertStringContainsString('Payable', $html);
        $this->assertStringContainsString('ED 518620', $html);
        $this->assertStringContainsString('CUSTOMER SATU', $html);
        $this->assertStringContainsString('UC : PELUNASAN A/P CUSTOMER SATU', $html);
        $this->assertStringContainsString('3,049,000.00', $html);
    }
}
