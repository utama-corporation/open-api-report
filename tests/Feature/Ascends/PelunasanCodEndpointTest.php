<?php

namespace Tests\Feature\Ascends;

use Tests\TestCase;

class PelunasanCodEndpointTest extends TestCase
{
    private const URL = '/api/internal/ascends/shared/custom-report/pelunasan-cod/pdf';

    public function test_renders_pdf_when_xml_has_rows(): void
    {
        $xml = <<<'XML'
<NewDataSet>
    <Table>
        <InvoiceDate>2026-12-03T00:00:00+07:00</InvoiceDate>
        <InvoiceNumber>SI/12/26/0308</InvoiceNumber>
        <CustomerName>ROYAL CRISTY</CustomerName>
        <BillingCity>MEDAN</BillingCity>
        <PaymentTerm>45</PaymentTerm>
        <Total>103550</Total>
        <Disc>0</Disc>
        <NetTotal>103550</NetTotal>
        <Ket>COD</Ket>
        <DateP>2026-12-04T00:00:00+07:00</DateP>
        <Amount>103550</Amount>
        <Status>Lunas</Status>
        <Age>1</Age>
        <Balance>0</Balance>
        <Disc2>2071</Disc2>
    </Table>
</NewDataSet>
XML;

        $response = $this->postJson(self::URL, [
            'xml' => $xml,
            'PerDate' => '2026-12-07',
        ]);

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertPdfDisposition($response, 'attachment', 'Laporan Pelunasan COD & CBD.pdf');
    }

    public function test_renders_empty_report_for_empty_dataset(): void
    {
        $response = $this->postJson(self::URL, [
            'xml' => '<?xml version="1.0" encoding="utf-8"?><NewDataSet />',
            'PerDate' => '2026-12-14',
        ]);

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertPdfDisposition($response, 'attachment', 'Laporan Pelunasan COD & CBD.pdf');
    }

    public function test_renders_empty_report_for_empty_dataset_with_per_tanggal_field(): void
    {
        $response = $this->postJson(self::URL, [
            'xml' => '<?xml version="1.0" encoding="utf-8"?><NewDataSet />',
            'Per Tanggal' => '14/12/2026',
        ]);

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertPdfDisposition($response, 'attachment', 'Laporan Pelunasan COD & CBD.pdf');
    }

    public function test_returns_explanatory_pdf_for_xml_without_known_records(): void
    {
        $response = $this->postJson(self::URL, [
            'xml' => '<NewDataSet><Lain><Nilai>1</Nilai></Lain></NewDataSet>',
            'PerDate' => '2026-12-14',
        ]);

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertPdfDisposition($response, 'attachment', 'Informasi Laporan.pdf');
    }

    public function test_returns_explanatory_pdf_when_xml_is_missing(): void
    {
        $response = $this->postJson(self::URL, [
            'PerDate' => '2026-12-07',
        ]);

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertPdfDisposition($response, 'attachment', 'Informasi Laporan.pdf');
    }
}
