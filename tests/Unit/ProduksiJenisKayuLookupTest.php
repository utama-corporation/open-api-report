<?php

namespace Tests\Unit;

use App\Services\ProduksiJenisKayuLookup;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class ProduksiJenisKayuLookupTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_it_attaches_jenis_kayu_by_group_and_label(): void
    {
        $connection = Mockery::mock();
        $connection->shouldReceive('select')
            ->once()
            ->withArgs(function (string $query, array $bindings): bool {
                return str_contains($query, 'FROM S4S_h h')
                    && str_contains($query, 'LEFT JOIN MstJenisKayu')
                    && str_contains($query, 'LEFT JOIN MstGrade g ON g.IdGrade = h.IdGrade')
                    && $bindings === ['R.1', 'R.2'];
            })
            ->andReturn([(object) ['label' => 'R.1', 'jenis' => 'RAMBUNG', 'grade' => 'FJLB C/C']]);
        $connection->shouldReceive('select')
            ->once()
            ->withArgs(function (string $query, array $bindings): bool {
                return str_contains($query, 'FROM ST_h h')
                    && ! str_contains($query, 'MstGrade')
                    && $bindings === ['E.1'];
            })
            ->andReturn([(object) ['label' => 'E.1', 'jenis' => 'JABON', 'grade' => null]]);

        DB::shouldReceive('connection')
            ->once()
            ->with('sqlsrv')
            ->andReturn($connection);

        $result = (new ProduksiJenisKayuLookup)->attach([
            ['Group' => 'S4S', 'NoLabel' => 'R.1'],
            ['Group' => 'S4S', 'NoLabel' => 'R.2'],
            ['Group' => 'ST', 'NoLabel' => 'E.1'],
            ['Group' => 'S4S', 'NoLabel' => ''],
            ['Group' => 'UNKNOWN', 'NoLabel' => 'X.1'],
        ], 'sqlsrv');

        $this->assertSame('RAMBUNG FJLB C/C', $result[0]['JenisKayu']);
        $this->assertArrayNotHasKey('JenisKayu', $result[1]);
        $this->assertSame('JABON', $result[2]['JenisKayu']);
        $this->assertArrayNotHasKey('JenisKayu', $result[3]);
        $this->assertArrayNotHasKey('JenisKayu', $result[4]);
    }
}
