<?php

namespace App\Http\Controllers;

use App\Http\Requests\GenerateDateRangeReportRequest;
use App\Services\PdfGenerator;
use App\Services\PembelianStTimelineHarianTonReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class PembelianStTimelineHarianTonController extends Controller
{
    public function index(): View
    {
        return view('reports.sawn-timber.pembelian-st-timeline-harian-ton-form');
    }

    public function previewPdf(
        GenerateDateRangeReportRequest $request,
        PembelianStTimelineHarianTonReportService $reportService,
        PdfGenerator $pdfGenerator,
    ) {
        return $this->renderPdf($request, $reportService, $pdfGenerator, true);
    }

    public function download(
        GenerateDateRangeReportRequest $request,
        PembelianStTimelineHarianTonReportService $reportService,
        PdfGenerator $pdfGenerator,
    ) {
        return $this->renderPdf($request, $reportService, $pdfGenerator, false);
    }

    private function renderPdf(
        GenerateDateRangeReportRequest $request,
        PembelianStTimelineHarianTonReportService $reportService,
        PdfGenerator $pdfGenerator,
        bool $attachment,
    ) {
        $generatedBy = $request->user() ?? auth('api')->user();

        if ($generatedBy === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return back()
                ->withInput()
                ->withErrors(['auth' => 'Silakan login terlebih dahulu untuk mencetak laporan.']);
        }

        $startDate = $request->startDate();
        $endDate = $request->endDate();

        try {
            $reportData = $reportService->buildDailyReportData($startDate, $endDate);
        } catch (RuntimeException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return back()
                ->withInput()
                ->withErrors(['report' => $exception->getMessage()]);
        }

        $dateColumns = is_array($reportData['date_columns'] ?? null) ? $reportData['date_columns'] : [];
        $orientation = count($dateColumns) > 6 ? 'landscape' : 'portrait';

        $pdf = $pdfGenerator->render('reports.sawn-timber.pembelian-st-timeline-harian-ton-pdf', [
            'reportData' => $reportData,
            'generatedBy' => $generatedBy,
            'generatedAt' => now(),
            'startDate' => $startDate,
            'endDate' => $endDate,
            'pdf_orientation' => $orientation,
            'pdf_simple_tables' => false,

            'pdf_column_count' => max(3, 3 + count($dateColumns)),
        ]);

        $filename = 'Laporan-Pembelian-ST-Time-Line-Harian-Ton.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('%s; filename="%s"', $attachment ? 'inline' : 'attachment', $filename),
        ]);
    }

    public function preview(
        GenerateDateRangeReportRequest $request,
        PembelianStTimelineHarianTonReportService $reportService,
    ): JsonResponse {
        $startDate = $request->startDate();
        $endDate = $request->endDate();

        try {
            $reportData = $reportService->buildDailyReportData($startDate, $endDate);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Preview laporan berhasil diambil.',
            'meta' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'TglAwal' => $startDate,
                'TglAkhir' => $endDate,
                'total_suppliers' => (int) (($reportData['summary']['total_suppliers'] ?? 0)),
                'total_days' => (int) (($reportData['summary']['total_days'] ?? 0)),
                'total_ton' => (float) (($reportData['summary']['total_ton'] ?? 0)),
            ],
            'summary' => $reportData['summary'] ?? [],
            'data' => $reportData,
        ]);
    }

    public function health(
        GenerateDateRangeReportRequest $request,
        PembelianStTimelineHarianTonReportService $reportService,
    ): JsonResponse {
        $startDate = $request->startDate();
        $endDate = $request->endDate();

        try {
            $result = $reportService->healthCheck($startDate, $endDate);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        $procedure = (string) config('reports.pembelian_st_timeline_harian_ton.stored_procedure', 'SP_LapPembelianSTTimeline');

        return response()->json([
            'message' => $result['is_healthy']
                ? "Struktur output {$procedure} valid."
                : "Struktur output {$procedure} berubah.",
            'meta' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'health' => $result,
        ]);
    }
}
