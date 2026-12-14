<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PdfGenerator;
use App\Services\PembelianStTimelineHarianTonReportService;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class PembelianStTimelineHarianTonReportFeatureTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('reports.report_auth.issuers', []);
        config()->set('reports.report_auth.audiences', []);
        config()->set('reports.report_auth.required_scope', null);
    }

    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_preview_endpoint_returns_daily_summary(): void
    {
        $user = User::factory()->make(['id' => 1]);

        $service = Mockery::mock(PembelianStTimelineHarianTonReportService::class);
        $service->shouldReceive('buildDailyReportData')
            ->once()
            ->with('2026-11-01', '2026-11-30')
            ->andReturn($this->reportData());

        $this->app->instance(PembelianStTimelineHarianTonReportService::class, $service);

        $this->withHeaders($this->authJsonHeaders($user))
            ->postJson('/api/reports/sawn-timber/pembelian-st-timeline-harian-ton', [
                'start_date' => '2026-11-01',
                'end_date' => '2026-11-30',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Preview laporan berhasil diambil.')
            ->assertJsonPath('meta.total_suppliers', 1)
            ->assertJsonPath('meta.total_days', 2)
            ->assertJsonPath('meta.total_ton', 9.6364)
            ->assertJsonPath('data.rows.0.supplier', 'ALUNG');
    }

    public function test_request_requires_a_date_range(): void
    {
        $user = User::factory()->make(['id' => 1]);
        $headers = $this->authJsonHeaders($user);

        $this->withHeaders($headers)
            ->postJson('/api/reports/sawn-timber/pembelian-st-timeline-harian-ton', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['start_date', 'end_date']);

        $this->withHeaders($headers)
            ->postJson('/api/reports/sawn-timber/pembelian-st-timeline-harian-ton', [
                'start_date' => '2026-11-30',
                'end_date' => '2026-11-01',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('end_date');
    }

    public function test_pdf_endpoint_returns_attachment(): void
    {
        $user = User::factory()->make(['id' => 1]);

        $service = Mockery::mock(PembelianStTimelineHarianTonReportService::class);
        $service->shouldReceive('buildDailyReportData')
            ->once()
            ->with('2026-11-01', '2026-11-30')
            ->andReturn($this->reportData());

        $pdfGenerator = Mockery::mock(PdfGenerator::class);
        $pdfGenerator->shouldReceive('render')
            ->once()
            ->andReturn('%PDF-1.4 mocked content');

        $this->app->instance(PembelianStTimelineHarianTonReportService::class, $service);
        $this->app->instance(PdfGenerator::class, $pdfGenerator);

        $response = $this->withHeaders($this->authJsonHeaders($user))
            ->post('/api/reports/sawn-timber/pembelian-st-timeline-harian-ton/pdf', [
                'start_date' => '2026-11-01',
                'end_date' => '2026-11-30',
            ])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertPdfDisposition($response, 'attachment', 'Laporan Pembelian ST Time Line Harian Ton');
    }

    public function test_health_endpoint_returns_source_health(): void
    {
        $user = User::factory()->make(['id' => 1]);

        $service = Mockery::mock(PembelianStTimelineHarianTonReportService::class);
        $service->shouldReceive('healthCheck')
            ->once()
            ->with('2026-11-01', '2026-11-30')
            ->andReturn([
                'is_healthy' => true,
                'expected_columns' => ['TglLaporan', 'Jenis', 'STTon'],
                'detected_columns' => ['TglLaporan', 'Jenis', 'STTon'],
                'missing_columns' => [],
                'extra_columns' => [],
                'row_count' => 28,
            ]);

        $this->app->instance(PembelianStTimelineHarianTonReportService::class, $service);

        $this->withHeaders($this->authJsonHeaders($user))
            ->postJson('/api/reports/sawn-timber/pembelian-st-timeline-harian-ton/health', [
                'start_date' => '2026-11-01',
                'end_date' => '2026-11-30',
            ])
            ->assertOk()
            ->assertJsonPath('health.is_healthy', true)
            ->assertJsonPath('health.row_count', 28);
    }

    public function test_report_endpoints_require_jwt_authentication(): void
    {
        $this->postJson('/api/reports/sawn-timber/pembelian-st-timeline-harian-ton', [
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
        ])->assertUnauthorized();
    }

    public function test_daily_report_data_groups_supplier_values_by_date(): void
    {
        $connection = Mockery::mock(ConnectionInterface::class);
        $connection->shouldReceive('getDriverName')->andReturn('sqlsrv');
        $connection->shouldReceive('select')
            ->once()
            ->andReturn([
                (object) ['NmSupplier' => 'B', 'TglLaporan' => '2026-11-01', 'STTon' => '2.5', 'PO' => '7.5', 'Sisa' => '3'],
                (object) ['NmSupplier' => 'A', 'TglLaporan' => '2026-11-02', 'STTon' => '1.25', 'PO' => '10', 'Sisa' => '4.5'],
                (object) ['NmSupplier' => 'A', 'TglLaporan' => '2026-11-02', 'STTon' => '0.75', 'PO' => '10', 'Sisa' => '4.5'],
            ]);

        DB::shouldReceive('connection')->once()->andReturn($connection);

        $data = (new PembelianStTimelineHarianTonReportService)->buildDailyReportData('2026-11-01', '2026-11-03');

        $this->assertSame(['2026-11-01', '2026-11-02', '2026-11-03'], $data['date_keys']);
        $this->assertSame(['A', 'B'], array_column($data['rows'], 'supplier'));
        $this->assertSame(10.0, $data['rows'][0]['po']);
        $this->assertSame(4.5, $data['rows'][0]['sisa']);
        $this->assertSame(7.5, $data['rows'][1]['po']);
        $this->assertSame(3.0, $data['rows'][1]['sisa']);
        $this->assertSame(2.0, $data['rows'][0]['total_ton']);
        $this->assertSame(2.0, $data['rows'][0]['min_ton']);
        $this->assertSame(2.0, $data['rows'][0]['max_ton']);
        $this->assertSame(2.0, $data['rows'][0]['avg_ton']);
        $this->assertSame(2.5, $data['rows'][1]['total_ton']);
        $this->assertSame(2.5, $data['rows'][1]['avg_ton']);
        $this->assertSame(0.0, $data['totals']['by_date']['2026-11-03']);
        $this->assertSame(4.5, $data['totals']['grand_total']);
        $this->assertSame(17.5, $data['totals']['po']);
        $this->assertSame(7.5, $data['totals']['sisa']);
        $this->assertSame(2.0, $data['totals']['min_ton']);
        $this->assertSame(2.5, $data['totals']['max_ton']);
        $this->assertSame(2.25, $data['totals']['avg_ton']);
        $this->assertSame(3, $data['summary']['total_days']);
    }

    public function test_pdf_view_renders_day_columns_and_totals(): void
    {
        $html = view('reports.sawn-timber.pembelian-st-timeline-harian-ton-pdf', [
            'reportData' => $this->reportData(),
            'generatedBy' => User::factory()->make(['name' => 'Ridho']),
            'generatedAt' => now(),
            'startDate' => '2026-11-01',
            'endDate' => '2026-11-30',
        ])->render();
        $text = strip_tags($html);

        $this->assertStringContainsString('Laporan Pembelian ST Time Line Harian (Ton)', $text);
        $this->assertStringContainsString('Periode 01-Nov-26 s/d 30-Nov-26', $text);
        $this->assertStringContainsString('ALUNG', $text);
        $this->assertStringContainsString('PO', $text);
        $this->assertStringContainsString('Sisa', $text);
        $this->assertStringContainsString('12.50', $text);
        $this->assertStringContainsString('3.75', $text);
        $this->assertStringContainsString('4.45', $text);
        $this->assertStringContainsString('5.18', $text);
        $this->assertStringContainsString('9.64', $text);
        $this->assertStringContainsString('4.82', $text);
        $this->assertStringContainsString('Grand Total', $text);
        $this->assertStringContainsString('Min', $text);
        $this->assertStringContainsString('Max', $text);
        $this->assertStringContainsString('Avg', $text);
    }

    /**
     * @return array<string, mixed>
     */
    private function reportData(): array
    {
        return [
            'date_columns' => [
                ['key' => '2026-11-19', 'day' => '19', 'month_key' => '2026-11', 'month_label' => 'Nov 2026'],
                ['key' => '2026-11-20', 'day' => '20', 'month_key' => '2026-11', 'month_label' => 'Nov 2026'],
            ],
            'date_keys' => ['2026-11-19', '2026-11-20'],
            'month_groups' => [
                ['key' => '2026-11', 'label' => 'Nov 2026', 'count' => 2],
            ],
            'rows' => [
                [
                    'supplier' => 'ALUNG',
                    'po' => 12.5,
                    'sisa' => 3.75,
                    'values' => ['2026-11-19' => 4.4542, '2026-11-20' => 5.1822],
                    'total_ton' => 9.6364,
                    'min_ton' => 4.4542,
                    'max_ton' => 5.1822,
                    'avg_ton' => 4.8182,
                ],
            ],
            'totals' => [
                'by_date' => ['2026-11-19' => 4.4542, '2026-11-20' => 5.1822],
                'grand_total' => 9.6364,
                'po' => 12.5,
                'sisa' => 3.75,
                'min_ton' => 4.4542,
                'max_ton' => 5.1822,
                'avg_ton' => 4.8182,
            ],
            'summary' => [
                'total_rows' => 2,
                'total_suppliers' => 1,
                'total_days' => 2,
                'total_ton' => 9.6364,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function authJsonHeaders(User $user): array
    {
        return [
            'Authorization' => 'Bearer '.$this->issueJwtForUser($user),
            'Accept' => 'application/json',
        ];
    }
}
