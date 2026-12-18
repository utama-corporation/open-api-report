<?php

namespace Tests\Unit;

use App\Services\BongkarStickReportService;
use Illuminate\Support\Facades\DB;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class BongkarStickReportServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_it_builds_only_sawntimber_with_ton_based_rendemen(): void
    {
        $report = (new BongkarStickReportService)->buildReportData('K.000315', [
            $this->spRow('Input', 'E.443432', 'RAMBUNG - MC 2', 0.3229, 0.2281, 110),
            $this->spRow('Input', 'E.444830', 'RAMBUNG - MC 2', 0.3346, 0.2362, 113),
            $this->spRow('Input', 'E.444902', 'RAMBUNG - MC 2', 0.4141, 0.2924, 144),
            $this->spRow('Output', 'E.448073', 'RAMBUNG - MC 2', 0.9663, 0.6824, 351),
        ]);

        $this->assertSame('K.000315', $report['meta']['no_bongkar_stick']);
        $this->assertSame('2022-10-31', $report['meta']['tanggal']->toDateString());
        $this->assertCount(1, $report['processes']);

        $process = $report['processes'][0];
        $this->assertSame('ST', $process['code']);
        $this->assertSame('Sawntimber', $process['name']);
        $this->assertCount(3, $process['input_rows']);
        $this->assertCount(1, $process['output_rows']);
        $this->assertSame([
            'count' => 3,
            'jmlh_batang' => 367,
            'kubik' => 1.0716,
            'ton' => 0.7567,
        ], $process['input_totals']);
        $this->assertSame([
            'count' => 1,
            'jmlh_batang' => 351,
            'kubik' => 0.9663,
            'ton' => 0.6824,
        ], $process['output_totals']);
        $this->assertEqualsWithDelta(0.6824 / 0.7567 * 100.0, $process['rendemen'], 0.0001);
        $this->assertSame('E.443432', $process['input_rows'][0]['no_label']);
        $this->assertEqualsWithDelta(0.2281, $process['input_rows'][0]['ton'], 0.0001);
        $this->assertSame(1, $report['summary']['process_count']);
    }

    public function test_missing_header_has_null_number_and_no_rows(): void
    {
        $report = (new BongkarStickReportService)->buildReportData('K.999999', []);

        $this->assertNull($report['meta']['no_bongkar_stick']);
        $this->assertCount(1, $report['processes']);
        $this->assertSame([], $report['processes'][0]['input_rows']);
        $this->assertSame([], $report['processes'][0]['output_rows']);
        $this->assertNull($report['processes'][0]['rendemen']);
    }

    public function test_fetch_executes_the_bongkar_stick_stored_procedure(): void
    {
        config()->set('reports.bongkar_stick.database_connection', 'sqlsrv');

        $connection = Mockery::mock();
        $connection->shouldReceive('select')
            ->once()
            ->withArgs(function (string $query, array $bindings): bool {
                return str_contains($query, 'EXEC SPWps_LapBongkarStick ?')
                    && $bindings === ['K.000315'];
            })
            ->andReturn([
                (object) $this->spRow('Input', 'E.443432', 'RAMBUNG - MC 2', 0.3229, 0.2281, 110),
            ]);

        DB::shouldReceive('connection')->once()->with('sqlsrv')->andReturn($connection);

        $report = (new BongkarStickReportService)->fetch('K.000315');

        $this->assertSame('K.000315', $report['meta']['no_bongkar_stick']);
        $this->assertSame('E.443432', $report['processes'][0]['input_rows'][0]['no_label']);
    }

    public function test_fetch_throws_when_the_document_is_not_found(): void
    {
        config()->set('reports.bongkar_stick.database_connection', 'sqlsrv');

        $connection = Mockery::mock();
        $connection->shouldReceive('select')->once()->andReturn([]);
        DB::shouldReceive('connection')->once()->with('sqlsrv')->andReturn($connection);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Data bongkar stick tidak ditemukan.');

        (new BongkarStickReportService)->fetch('K.999999');
    }

    /**
     * @return array<string, mixed>
     */
    private function spRow(
        string $arah,
        string $label,
        string $jenis,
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
            'JenisKayuGrade' => $jenis,
            'Tebal' => 20.0,
            'Lebar' => 123.0,
            'Panjang' => 4.0,
            'JmlhBatang' => $batang,
            'Kubik' => $kubik,
            'Ton' => $ton,
            'NoSPKTujuan' => null,
        ];
    }
}
