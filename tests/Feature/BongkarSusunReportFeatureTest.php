<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\BongkarSusunReportService;
use App\Services\PdfGenerator;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class BongkarSusunReportFeatureTest extends TestCase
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

    public function test_preview_endpoint_returns_bongkar_susun_summary(): void
    {
        $user = User::factory()->make(['id' => 1]);
        $report = $this->reportData();

        $service = Mockery::mock(BongkarSusunReportService::class);
        $service->shouldReceive('fetch')
            ->once()
            ->with('Z.003451')
            ->andReturn($report);

        $this->app->instance(BongkarSusunReportService::class, $service);

        $this->withHeaders($this->authJsonHeaders($user))
            ->postJson('/api/reports/bongkar-susun', [
                'NoBongkarSusun' => 'Z.003451',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Preview laporan berhasil diambil.')
            ->assertJsonPath('meta.no_bongkar_susun', 'Z.003451')
            ->assertJsonPath('meta.NoBongkarSusun', 'Z.003451')
            ->assertJsonPath('meta.tanggal', '2026-12-12')
            ->assertJsonPath('meta.process_count', 8)
            ->assertJsonPath('meta.input_row_count', 4)
            ->assertJsonPath('meta.output_row_count', 2)
            ->assertJsonPath('data.processes.0.input_totals.ton', 0.2788)
            ->assertJsonPath('data.processes.0.output_totals.ton', 0.2791)
            ->assertJsonPath('data.processes.1.code', 'S4S')
            ->assertJsonPath('data.processes.1.input_totals.kubik', 2.7945)
            ->assertJsonPath('data.processes.1.output_totals.kubik', 2.7946);
    }

    public function test_request_requires_a_valid_bongkar_susun_number(): void
    {
        $user = User::factory()->make(['id' => 1]);
        $headers = $this->authJsonHeaders($user);

        $this->withHeaders($headers)
            ->postJson('/api/reports/bongkar-susun', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('no_bongkar_susun');

        $this->withHeaders($headers)
            ->postJson('/api/reports/bongkar-susun', [
                'no_bongkar_susun' => str_repeat('Z', 51),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('no_bongkar_susun');
    }

    public function test_unknown_bongkar_susun_returns_unprocessable_response(): void
    {
        $user = User::factory()->make(['id' => 1]);

        $service = Mockery::mock(BongkarSusunReportService::class);
        $service->shouldReceive('fetch')
            ->once()
            ->with('Z.999999')
            ->andThrow(new RuntimeException('Data bongkar susun tidak ditemukan.'));

        $this->app->instance(BongkarSusunReportService::class, $service);

        $this->withHeaders($this->authJsonHeaders($user))
            ->postJson('/api/reports/bongkar-susun', [
                'no_bongkar_susun' => 'Z.999999',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Data bongkar susun tidak ditemukan.');
    }

    public function test_pdf_endpoint_returns_attachment(): void
    {
        $user = User::factory()->make(['id' => 1]);
        $report = $this->reportData();

        $service = Mockery::mock(BongkarSusunReportService::class);
        $service->shouldReceive('fetch')
            ->once()
            ->with('Z.003451')
            ->andReturn($report);

        $pdfGenerator = Mockery::mock(PdfGenerator::class);
        $pdfGenerator->shouldReceive('render')
            ->once()
            ->withArgs(function (string $view, array $data): bool {
                return $view === 'reports.bongkar-susun.bongkar-susun-pdf'
                    && ($data['pdf_orientation'] ?? null) === 'landscape'
                    && ($data['report']['meta']['no_bongkar_susun'] ?? null) === 'Z.003451';
            })
            ->andReturn('%PDF-1.4 mocked content');

        $this->app->instance(BongkarSusunReportService::class, $service);
        $this->app->instance(PdfGenerator::class, $pdfGenerator);

        $response = $this->withHeaders($this->authJsonHeaders($user))
            ->post('/api/reports/bongkar-susun/pdf', [
                'no_bongkar_susun' => 'Z.003451',
                'preview_pdf' => 1,
            ])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertPdfDisposition($response, 'attachment', 'Laporan Bongkar Susun Z.003451');
    }

    public function test_health_endpoint_returns_source_health(): void
    {
        $user = User::factory()->make(['id' => 1]);

        $service = Mockery::mock(BongkarSusunReportService::class);
        $service->shouldReceive('healthCheck')
            ->once()
            ->with('Z.003451')
            ->andReturn([
                'is_healthy' => true,
                'expected_columns' => ['NoBongkarSusun'],
                'detected_columns' => ['NoBongkarSusun'],
                'missing_columns' => [],
                'extra_columns' => [],
                'row_count' => 25,
            ]);

        $this->app->instance(BongkarSusunReportService::class, $service);

        $this->withHeaders($this->authJsonHeaders($user))
            ->postJson('/api/reports/bongkar-susun/health', [
                'no_bongkar_susun' => 'Z.003451',
            ])
            ->assertOk()
            ->assertJsonPath('health.is_healthy', true)
            ->assertJsonPath('health.row_count', 25);
    }

    public function test_report_endpoints_require_jwt_authentication(): void
    {
        $this->postJson('/api/reports/bongkar-susun', [
            'no_bongkar_susun' => 'Z.003451',
        ])->assertUnauthorized();
    }

    public function test_pdf_view_renders_all_processes_inputs_outputs_and_totals(): void
    {
        $report = $this->reportData();

        $html = view('reports.bongkar-susun.bongkar-susun-pdf', [
            'report' => $report,
            'generatedBy' => User::factory()->make(['name' => 'Ridho']),
            'generatedAt' => now(),
        ])->render();
        $text = strip_tags($html);

        $this->assertStringContainsString('Laporan Bongkar Susun', $text);
        $this->assertStringContainsString('No. Bongkar Susun : Z.003451', $text);
        $this->assertStringNotContainsString('report-title-box', $html);
        $this->assertStringNotContainsString('report-no-box', $html);
        foreach (['Sawntimber', 'S4S', 'FINGER JOINT', 'MOULDING', 'LAMINATING', 'CROSS CUT AKHIR', 'SANDING', 'PACKING / BARANG JADI'] as $name) {
            $this->assertStringContainsString($name, $text);
        }
        $this->assertSame(8, substr_count($html, 'class="process-label"'));
        $this->assertSame(16, substr_count($html, '<table class="detail-table">'));
        $this->assertSame(2, substr_count($html, '>Ton</th>'), 'Kolom Ton hanya untuk tabel Sawntimber.');
        $this->assertStringContainsString('E.523015', $text);
        $this->assertStringContainsString('0.2788', $text);
        $this->assertStringContainsString('0.2791', $text);
        $this->assertStringContainsString('R.064213', $text);
        $this->assertStringContainsString('R.064426', $text);
        $this->assertStringContainsString('R.064493', $text);
        $this->assertStringContainsString('RAMBUNG C/C', $text);
        $this->assertStringContainsString('2.7945', $text);
        $this->assertStringContainsString('2.7946', $text);
        $this->assertStringContainsString('Data input tidak tersedia.', $text);
        $this->assertStringContainsString('Data output tidak tersedia.', $text);
        $this->assertMatchesRegularExpression(
            '/Rendemen\s*:\s*\(0\.2791 \+ 0\.0000\)\s*\/\s*0\.2788\s*=\s*100\.11%/',
            $text,
        );
        $this->assertMatchesRegularExpression(
            '/Rendemen\s*:\s*\(2\.7946 \+ 0\.0000\)\s*\/\s*2\.7945\s*=\s*100\.00%/',
            $text,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function reportData(): array
    {
        return (new BongkarSusunReportService)->buildReportData('Z.003451', [
            $this->spRow('ST', 'Input', 'E.523015', 'JABON', 0.3947, 100, '2019-NO', 0.2788),
            $this->spRow('ST', 'Output', 'E.523017', 'JABON', 0.3953, 100, '2019-NO', 0.2791),
            $this->spRow('S4S', 'Input', 'R.064213', 'RAMBUNG C/C', 0.5, 100, '2026-57'),
            $this->spRow('S4S', 'Input', 'R.064426', 'RAMBUNG A/B', 2.2945, 420, '2026-46'),
            $this->spRow('S4S', 'Input', 'R.064487', 'RAMBUNG A/B', 0.0, 0, '2019-NO'),
            $this->spRow('S4S', 'Output', 'R.064493', 'RAMBUNG A/B', 2.7946, 950, '2019-NO'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function spRow(
        string $proses,
        string $arah,
        string $label,
        string $jenis,
        float $kubik,
        int $batang,
        string $noSpk,
        ?float $ton = null,
    ): array {
        return [
            'NoBongkarSusun' => 'Z.003451',
            'Tanggal' => '2026-12-12',
            'Proses' => $proses,
            'Arah' => $arah,
            'NoUrut' => 1,
            'NoLabel' => $label,
            'JenisKayuGrade' => $jenis,
            'Tebal' => 27.0,
            'Lebar' => 39.0,
            'Panjang' => 1000.0,
            'JmlhBatang' => $batang,
            'Kubik' => $kubik,
            'Ton' => $ton,
            'NoSPKTujuan' => $noSpk,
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
