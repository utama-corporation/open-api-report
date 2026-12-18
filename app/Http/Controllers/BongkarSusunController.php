<?php

namespace App\Http\Controllers;

use App\Http\Requests\GenerateBongkarSusunReportRequest;
use App\Services\BongkarSusunReportService;
use App\Services\PdfGenerator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class BongkarSusunController extends Controller
{
    public function index(): View
    {
        return view('reports.bongkar-susun.bongkar-susun-form');
    }

    public function download(
        GenerateBongkarSusunReportRequest $request,
        BongkarSusunReportService $reportService,
        PdfGenerator $pdfGenerator,
    ) {
        $noBongkarSusun = $request->noBongkarSusun();
        $generatedBy = $this->resolveReportGeneratedBy($request);

        try {
            $report = $reportService->fetch($noBongkarSusun);
        } catch (RuntimeException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return back()->withInput()->withErrors(['report' => $exception->getMessage()]);
        }

        $pdf = $pdfGenerator->render('reports.bongkar-susun.bongkar-susun-pdf', [
            'report' => $report,
            'generatedBy' => $generatedBy,
            'generatedAt' => now(),
            'pdf_orientation' => 'landscape',
            'pdf_simple_tables' => false,
        ]);

        $filename = sprintf(
            'Laporan-Bongkar-Susun-%s.pdf',
            str_replace(['\\', '/', ' '], '-', $noBongkarSusun),
        );
        $dispositionType = $request->boolean('preview_pdf') ? 'attachment' : 'inline';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('%s; filename="%s"', $dispositionType, $filename),
        ]);
    }

    public function preview(
        GenerateBongkarSusunReportRequest $request,
        BongkarSusunReportService $reportService,
    ): JsonResponse {
        $noBongkarSusun = $request->noBongkarSusun();

        try {
            $report = $reportService->fetch($noBongkarSusun);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Preview laporan berhasil diambil.',
            'meta' => [
                'no_bongkar_susun' => $report['meta']['no_bongkar_susun'] ?? $noBongkarSusun,
                'NoBongkarSusun' => $report['meta']['no_bongkar_susun'] ?? $noBongkarSusun,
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
        GenerateBongkarSusunReportRequest $request,
        BongkarSusunReportService $reportService,
    ): JsonResponse {
        $noBongkarSusun = $request->noBongkarSusun();

        try {
            $result = $reportService->healthCheck($noBongkarSusun);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'message' => $result['is_healthy']
                ? 'Struktur output SPWps_LapBongkarSusun valid.'
                : 'Struktur output SPWps_LapBongkarSusun berubah.',
            'meta' => [
                'no_bongkar_susun' => $noBongkarSusun,
                'NoBongkarSusun' => $noBongkarSusun,
            ],
            'health' => $result,
        ]);
    }
}
