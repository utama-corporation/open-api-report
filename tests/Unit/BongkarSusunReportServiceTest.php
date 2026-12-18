<?php

namespace Tests\Unit;

use App\Services\BongkarSusunReportService;
use Illuminate\Support\Facades\DB;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class BongkarSusunReportServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_it_builds_all_processes_in_order_with_input_output_totals(): void
    {
        $report = (new BongkarSusunReportService)->buildReportData('Z.003451', [
            $this->spRow('S4S', 'Input', 'R.064213', 'RAMBUNG C/C', 1.5, 100),
            $this->spRow('S4S', 'Input', 'R.064213', 'RAMBUNG C/C', 0.5, 50),
            $this->spRow('S4S', 'Input', 'R.064426', 'RAMBUNG A/B', 0.7945, 40),
            $this->spRow('S4S', 'Output', 'R.064493', 'RAMBUNG A/B', 2.7946, 100),
        ]);

        $this->assertSame(
            ['ST', 'S4S', 'FJ', 'MLD', 'LMT', 'CCA', 'SND', 'BJ'],
            array_column($report['processes'], 'code'),
        );
        $this->assertSame('Z.003451', $report['meta']['no_bongkar_susun']);
        $this->assertSame('2026-12-12', $report['meta']['tanggal']->toDateString());

        $s4s = $report['processes'][1];
        $this->assertSame('S4S', $s4s['name']);
        $this->assertCount(3, $s4s['input_rows']);
        $this->assertSame([
            'count' => 2,
            'jmlh_batang' => 190,
            'kubik' => 2.7945,
            'ton' => 0.0,
        ], $s4s['input_totals']);
        $this->assertSame([
            'count' => 1,
            'jmlh_batang' => 100,
            'kubik' => 2.7946,
            'ton' => 0.0,
        ], $s4s['output_totals']);
        $this->assertEqualsWithDelta(100.003577, $s4s['rendemen'], 0.0001);
        $this->assertSame('RAMBUNG C/C', $s4s['input_rows'][0]['jenis_kayu']);
        $this->assertSame('2026-57', $s4s['input_rows'][0]['no_spk_tujuan']);

        $this->assertSame(8, $report['summary']['process_count']);
        $this->assertSame(3, $report['summary']['input_row_count']);
        $this->assertSame(1, $report['summary']['output_row_count']);
    }

    public function test_sawntimber_uses_ton_totals_and_ton_based_rendemen(): void
    {
        $report = (new BongkarSusunReportService)->buildReportData('Z.003450', [
            $this->spRow('ST', 'Input', 'E.523015', 'JABON', 0.2, 100, 0.15),
            $this->spRow('ST', 'Input', 'E.523017', 'JABON', 0.1, 50, 0.05),
            $this->spRow('ST', 'Output', 'E.523019', 'JABON', 0.31, 150, 0.21),
            $this->spRow('S4S', 'Input', 'R.000001', 'RAMBUNG', 1.0, 10),
            $this->spRow('S4S', 'Output', 'R.000002', 'RAMBUNG', 0.5, 5),
        ]);

        $st = $report['processes'][0];
        $s4s = $report['processes'][1];

        $this->assertSame('ST', $st['code']);
        $this->assertEqualsWithDelta(0.30, $st['input_totals']['kubik'], 0.0001);
        $this->assertEqualsWithDelta(0.20, $st['input_totals']['ton'], 0.0001);
        $this->assertEqualsWithDelta(0.21, $st['output_totals']['ton'], 0.0001);
        $this->assertEqualsWithDelta(105.0, $st['rendemen'], 0.0001);
        $this->assertEqualsWithDelta(0.15, $st['input_rows'][0]['ton'], 0.0001);

        // Proses selain Sawn Timber tetap memakai Kubik.
        $this->assertEqualsWithDelta(50.0, $s4s['rendemen'], 0.0001);
        $this->assertNull($s4s['input_rows'][0]['ton']);
    }

    public function test_processes_without_rows_stay_empty_and_have_null_rendemen(): void
    {
        $report = (new BongkarSusunReportService)->buildReportData('Z.003451', []);

        $this->assertNull($report['meta']['no_bongkar_susun']);
        $this->assertCount(8, $report['processes']);
        foreach ($report['processes'] as $process) {
            $this->assertSame([], $process['input_rows']);
            $this->assertSame([], $process['output_rows']);
            $this->assertNull($process['rendemen']);
        }
    }

    public function test_fetch_executes_the_bongkar_susun_stored_procedure(): void
    {
        config()->set('reports.bongkar_susun.database_connection', 'sqlsrv');

        $connection = Mockery::mock();
        $connection->shouldReceive('select')
            ->once()
            ->withArgs(function (string $query, array $bindings): bool {
                return str_contains($query, 'EXEC SPWps_LapBongkarSusun ?')
                    && $bindings === ['Z.003451'];
            })
            ->andReturn([
                (object) $this->spRow('S4S', 'Input', 'R.064213', 'RAMBUNG C/C', 2.7945, 234),
            ]);

        DB::shouldReceive('connection')->once()->with('sqlsrv')->andReturn($connection);

        $report = (new BongkarSusunReportService)->fetch('Z.003451');

        $this->assertSame('Z.003451', $report['meta']['no_bongkar_susun']);
        $this->assertSame('R.064213', $report['processes'][1]['input_rows'][0]['no_label']);
    }

    public function test_fetch_throws_when_the_document_is_not_found(): void
    {
        config()->set('reports.bongkar_susun.database_connection', 'sqlsrv');

        $connection = Mockery::mock();
        $connection->shouldReceive('select')->once()->andReturn([]);
        DB::shouldReceive('connection')->once()->with('sqlsrv')->andReturn($connection);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Data bongkar susun tidak ditemukan.');

        (new BongkarSusunReportService)->fetch('Z.999999');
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
            'NoSPKTujuan' => '2026-57',
        ];
    }
}
