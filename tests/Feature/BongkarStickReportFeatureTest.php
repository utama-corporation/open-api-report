<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\BongkarStickReportService;
use App\Services\PdfGenerator;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class BongkarStickReportFeatureTest extends TestCase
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

    public function test_preview_endpoint_returns_bongkar_stick_summary(): void
    {
        $user = User::factory()->make(['id' => 1]);
        $report = $this->reportData();

        $service = Mockery::mock(BongkarStickReportService::class);
        $service->shouldReceive('fetch')
            ->once()
            ->with('K.000315')
            ->andReturn($report);

        $this->app->instance(BongkarStickReportService::class, $service);

        $this->withHeaders($this->authJsonHeaders($user))
            ->postJson('/api/reports/bongkar-stick', [
                'NoBongkarStick' => 'K.000315',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Preview laporan berhasil diambil.')
            ->assertJsonPath('meta.no_bongkar_stick', 'K.000315')
            ->assertJsonPath('meta.NoBongkarStick', 'K.000315')
            ->assertJsonPath('meta.tanggal', '2022-10-31')
            ->assertJsonPath('meta.process_count', 1)
            ->assertJsonPath('meta.input_row_count', 3)
            ->assertJsonPath('meta.output_row_count', 1)
            ->assertJsonPath('data.processes.0.code', 'ST')
            ->assertJsonPath('data.processes.0.input_totals.kubik', 1.0716)
            ->assertJsonPath('data.processes.0.input_totals.ton', 0.7567)
            ->assertJsonPath('data.processes.0.output_totals.kubik', 0.9663)
            ->assertJsonPath('data.processes.0.output_totals.ton', 0.6824);
    }

    public function test_short_bongkar_stick_number_is_padded_to_database_format(): void
    {
        $user = User::factory()->make(['id' => 1]);
        $report = $this->reportData();

        $service = Mockery::mock(BongkarStickReportService::class);
        $service->shouldReceive('fetch')
            ->once()
            ->with('K.000315')
            ->andReturn($report);

        $this->app->instance(BongkarStickReportService::class, $service);

        $this->withHeaders($this->authJsonHeaders($user))
            ->postJson('/api/reports/bongkar-stick', [
                'NoBongkarStick' => 'K.00315',
            ])
            ->assertOk()
            ->assertJsonPath('meta.no_bongkar_stick', 'K.000315');
    }

    public function test_request_requires_a_valid_bongkar_stick_number(): void
    {
        $user = User::factory()->make(['id' => 1]);
        $headers = $this->authJsonHeaders($user);

        $this->withHeaders($headers)
            ->postJson('/api/reports/bongkar-stick', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('no_bongkar_stick');

        $this->withHeaders($headers)
            ->postJson('/api/reports/bongkar-stick', [
                'no_bongkar_stick' => str_repeat('K', 51),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('no_bongkar_stick');
    }

    public function test_unknown_bongkar_stick_returns_unprocessable_response(): void
    {
        $user = User::factory()->make(['id' => 1]);

        $service = Mockery::mock(BongkarStickReportService::class);
        $service->shouldReceive('fetch')
            ->once()
            ->with('K.999999')
            ->andThrow(new RuntimeException('Data bongkar stick tidak ditemukan.'));

        $this->app->instance(BongkarStickReportService::class, $service);

        $this->withHeaders($this->authJsonHeaders($user))
            ->postJson('/api/reports/bongkar-stick', [
                'no_bongkar_stick' => 'K.999999',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Data bongkar stick tidak ditemukan.');
    }

    public function test_pdf_endpoint_returns_attachment(): void
    {
        $user = User::factory()->make(['id' => 1]);
        $report = $this->reportData();

        $service = Mockery::mock(BongkarStickReportService::class);
        $service->shouldReceive('fetch')
            ->once()
            ->with('K.000315')
            ->andReturn($report);

        $pdfGenerator = Mockery::mock(PdfGenerator::class);
        $pdfGenerator->shouldReceive('render')
            ->once()
            ->withArgs(function (string $view, array $data): bool {
                return $view === 'reports.bongkar-stick.bongkar-stick-pdf'
                    && ($data['pdf_orientation'] ?? null) === 'landscape'
                    && ($data['report']['meta']['no_bongkar_stick'] ?? null) === 'K.000315';
            })
            ->andReturn('%PDF-1.4 mocked content');

        $this->app->instance(BongkarStickReportService::class, $service);
        $this->app->instance(PdfGenerator::class, $pdfGenerator);

        $response = $this->withHeaders($this->authJsonHeaders($user))
            ->post('/api/reports/bongkar-stick/pdf', [
                'no_bongkar_stick' => 'K.000315',
                'preview_pdf' => 1,
            ])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertPdfDisposition($response, 'attachment', 'Laporan Bongkar Stick K.000315');
    }

    public function test_health_endpoint_returns_source_health(): void
    {
        $user = User::factory()->make(['id' => 1]);

        $service = Mockery::mock(BongkarStickReportService::class);
        $service->shouldReceive('healthCheck')
            ->once()
            ->with('K.000315')
            ->andReturn([
                'is_healthy' => true,
                'expected_columns' => ['NoBongkarStick'],
                'detected_columns' => ['NoBongkarStick'],
                'missing_columns' => [],
                'extra_columns' => [],
                'row_count' => 13,
            ]);

        $this->app->instance(BongkarStickReportService::class, $service);

        $this->withHeaders($this->authJsonHeaders($user))
            ->postJson('/api/reports/bongkar-stick/health', [
                'no_bongkar_stick' => 'K.000315',
            ])
            ->assertOk()
            ->assertJsonPath('health.is_healthy', true)
            ->assertJsonPath('health.row_count', 13);
    }

    public function test_report_endpoints_require_jwt_authentication(): void
    {
        $this->postJson('/api/reports/bongkar-stick', [
            'no_bongkar_stick' => 'K.000315',
        ])->assertUnauthorized();
    }

    public function test_pdf_view_renders_only_sawntimber_with_ton_and_rendemen_from_ton(): void
    {
        $report = $this->reportData();

        $html = view('reports.bongkar-stick.bongkar-stick-pdf', [
            'report' => $report,
            'generatedBy' => User::factory()->make(['name' => 'Ridho']),
            'generatedAt' => now(),
        ])->render();
        $text = strip_tags($html);

        $this->assertStringContainsString('Laporan Bongkar Stick', $text);
        $this->assertStringContainsString('No. Bongkar Stick : K.000315', $text);
        $this->assertStringNotContainsString('report-title-box', $html);
        $this->assertStringNotContainsString('report-no-box', $html);
        $this->assertSame(1, substr_count($html, 'class="process-label"'));
        $this->assertSame(1, substr_count($html, '>Sawntimber<'));
        $this->assertSame(2, substr_count($html, '<table class="detail-table">'));
        $this->assertSame(2, substr_count($html, '>Ton</th>'));
        $this->assertStringContainsString('E.443432', $text);
        $this->assertStringContainsString('E.444830', $text);
        $this->assertStringContainsString('E.444902', $text);
        $this->assertStringContainsString('E.448073', $text);
        $this->assertStringContainsString('1.0716', $text);
        $this->assertStringContainsString('0.7567', $text);
        $this->assertStringContainsString('0.9663', $text);
        $this->assertStringContainsString('0.6824', $text);
        $this->assertStringNotContainsString('FINGER JOINT', $text);
        $this->assertStringNotContainsString('MOULDING', $text);
        $this->assertMatchesRegularExpression(
            '/Rendemen\s*:\s*\(0\.6824 \+ 0\.0000\)\s*\/\s*0\.7567\s*=\s*90\.18%/',
            $text,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function reportData(): array
    {
        return (new BongkarStickReportService)->buildReportData('K.000315', [
            $this->spRow('Input', 'E.443432', 0.3229, 0.2281, 110),
            $this->spRow('Input', 'E.444830', 0.3346, 0.2362, 113),
            $this->spRow('Input', 'E.444902', 0.4141, 0.2924, 144),
            $this->spRow('Output', 'E.448073', 0.9663, 0.6824, 351),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function spRow(
        string $arah,
        string $label,
        float $kubik,
        float $ton,
        int $batang,
    ): array {
        return [
            'NoBongkarStick' => 'K.000315',
            'Tanggal' => '2022-10-31',
            'Proses' => 'ST',
            'Arah' => $arah,
            'NoUrut' => 1,
            'NoLabel' => $label,
            'JenisKayuGrade' => 'RAMBUNG - MC 2',
            'Tebal' => 20.0,
            'Lebar' => 123.0,
            'Panjang' => 4.0,
            'JmlhBatang' => $batang,
            'Kubik' => $kubik,
            'Ton' => $ton,
            'NoSPKTujuan' => null,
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
