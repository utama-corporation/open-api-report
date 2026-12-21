<?php

namespace Tests\Unit\Ascends;

use App\Services\Ascends\Shared\CustomReport\PelunasanCodReportService;
use RuntimeException;
use Tests\TestCase;

class PelunasanCodReportServiceTest extends TestCase
{
    public function test_renders_empty_report_for_empty_dataset(): void
    {
        $data = (new PelunasanCodReportService)->buildReportDataFromXml(
            '<?xml version="1.0" encoding="utf-8"?><NewDataSet />',
            'test',
            ['per_date' => '2026-12-14']
        );

        $this->assertSame([], $data['sections']);
        $this->assertSame(0.0, $data['grand_total_total']);
        $this->assertSame(0.0, $data['grand_total_net']);
        $this->assertSame(0.0, $data['grand_total_amount']);
        $this->assertSame('Per Tanggal : 14-Des-26', $data['period_label']);
    }

    public function test_empty_dataset_without_any_date_leaves_subtitle_empty(): void
    {
        $data = (new PelunasanCodReportService)->buildReportDataFromXml(
            '<?xml version="1.0" encoding="utf-8"?><NewDataSet />',
            'test',
            []
        );

        $this->assertSame('', $data['period_label']);
    }

    public function test_empty_dataset_uses_per_tanggal_filter_as_period_label(): void
    {
        $data = (new PelunasanCodReportService)->buildReportDataFromXml(
            '<?xml version="1.0" encoding="utf-8"?><NewDataSet />',
            'test',
            ['Per Tanggal' => '14/12/2026']
        );

        $this->assertSame([], $data['sections']);
        $this->assertSame('Per Tanggal : 14-Des-26', $data['period_label']);
    }

    public function test_rejects_xml_without_known_records(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Data tidak ditemukan pada XML.');

        (new PelunasanCodReportService)->buildReportDataFromXml(
            '<NewDataSet><Lain><Nilai>1</Nilai></Lain></NewDataSet>',
            'test',
            ['per_date' => '2026-12-14']
        );
    }
}
