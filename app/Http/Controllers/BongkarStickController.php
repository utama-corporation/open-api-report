<?php

namespace App\Http\Controllers;

use App\Http\Requests\GenerateBongkarStickReportRequest;
use App\Services\BongkarStickReportService;
use App\Services\PdfGenerator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class BongkarStickController extends Controller
{
    public function index(): View
    {
        return view('reports.bongkar-stick.bongkar-stick-form');
    }

    public function download(
        GenerateBongkarStickReportRequest $request,
        BongkarStickReportService $reportService,
        PdfGenerator $pdfGenerator,
    ) {
        $noBongkarStick = $request->noBongkarStick();
        $generatedBy = $this->resolveReportGeneratedBy($request);

        try {
            $report = $reportService->fetch($noBongkarStick);
        } catch (RuntimeException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return back()->withInput()->withErrors(['report' => $exception->getMessage()]);
        }

        $pdf = $pdfGenerator->render('reports.bongkar-stick.bongkar-stick-pdf', [
            'report' => $report,
            'generatedBy' => $generatedBy,
            'generatedAt' => now(),
            'pdf_orientation' => 'landscape',
            'pdf_simple_tables' => false,
        ]);

        $filename = sprintf(
            'Laporan-Bongkar-Stick-%s.pdf',
            str_replace(['\\', '/', ' '], '-', $noBongkarStick),
        );
        $dispositionType = $request->boolean('preview_pdf') ? 'attachment' : 'inline';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('%s; filename="%s"', $dispositionType, $filename),
        ]);
    }

    public function preview(
        GenerateBongkarStickReportRequest $request,
        BongkarStickReportService $reportService,
    ): JsonResponse {
        $noBongkarStick = $request->noBongkarStick();

        try {
            $report = $reportService->fetch($noBongkarStick);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Preview laporan berhasil diambil.',
            'meta' => [
                'no_bongkar_stick' => $report['meta']['no_bongkar_stick'] ?? $noBongkarStick,
                'NoBongkarStick' => $report['meta']['no_bongkar_stick'] ?? $noBongkarStick,
                'tanggal' => optional($report['meta']['tanggal'] ?? null)->toDateString(),
                'process_count' => count($report['processes'] ?? []),
                'input_row_count' => (int) ($report['summary']['input_row_count'] ?? 0),
                'output_row_count' => (int) ($report['summary']['output_row_count'] ?? 0),
            ],
            'summary' => $report['summary'] ?? [],
            'data' => $report,
        ]);
    }

    public function health(
        GenerateBongkarStickReportRequest $request,
        BongkarStickReportService $reportService,
    ): JsonResponse {
        $noBongkarStick = $request->noBongkarStick();

        try {
            $result = $reportService->healthCheck($noBongkarStick);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'message' => $result['is_healthy']
                ? 'Struktur output SPWps_LapBongkarStick valid.'
                : 'Struktur output SPWps_LapBongkarStick berubah.',
            'meta' => [
                'no_bongkar_stick' => $noBongkarStick,
                'NoBongkarStick' => $noBongkarStick,
            ],
            'health' => $result,
        ]);
    }
}
