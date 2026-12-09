<?php

namespace Tests\Feature;

use App\Services\Ascends\Shared\GeneralLedger\JournalDetails\LaporanLabaRugiGsuDbReportService;
use App\Services\PdfGenerator;
use Mockery;
use Tests\TestCase;

class AscendsLaporanLabaRugiGsuDbEndpointTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_endpoint_takes_period_from_xml_and_renders_gsu_report(): void
    {
        $xml = '<NewDataSet><invoices><Voucher_x0020_Date>2026-11-30T00:00:00+07:00</Voucher_x0020_Date></invoices></NewDataSet>';

        $service = Mockery::mock(LaporanLabaRugiGsuDbReportService::class);
        $service->shouldReceive('buildReportData')
            ->once()
            ->with('GSU', '01/11/2026', '30/11/2026')
            ->andReturn([
                'title' => 'Laporan Laba Rugi',
                'company' => 'GSU',
                'period_label' => 'Dari 01-Nov-26 s/d 30-Nov-26',
                'printed_by' => '',
            ]);

        $pdfGenerator = Mockery::mock(PdfGenerator::class);
        $pdfGenerator->shouldReceive('render')
            ->once()
            ->with('ascends.shared.general_ledger.journal_details.laporan_laba_rugi_gsu.pdf', Mockery::type('array'))
            ->andReturn('%PDF-1.4 mocked content');

        $this->app->instance(LaporanLabaRugiGsuDbReportService::class, $service);
        $this->app->instance(PdfGenerator::class, $pdfGenerator);

        $response = $this->postJson('/api/internal/ascends/gsu/general_ledger/journal_details/laporan-laba-rugi/db/pdf', [
            'xml' => $xml,
        ])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertPdfDisposition($response, 'attachment', 'Laporan Laba Rugi (GSU)');
    }
}
