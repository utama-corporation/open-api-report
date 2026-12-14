<?php

namespace App\Http\Controllers;

use App\Services\Ascends\Shared\GeneralLedger\JournalDetails\LaporanLabaRugiGsuV2DbReportService;
use App\Services\PdfGenerator;
use Illuminate\Http\Request;
use RuntimeException;

class LaporanLabaRugiV2FormController extends Controller
{
    public function index()
    {
        $defaultEnd = now()->subMonthNoOverflow()->endOfMonth();
        $defaultStart = $defaultEnd->copy()->startOfMonth();

        return view('reports.ascends.laporan-laba-rugi-2-form', [
            'defaultStart' => $defaultStart->format('Y-m-d'),
            'defaultEnd' => $defaultEnd->format('Y-m-d'),
        ]);
    }

    public function pdf(
        Request $request,
        LaporanLabaRugiGsuV2DbReportService $reportService,
        PdfGenerator $pdfGenerator,
    ) {
        $validated = $request->validate([
            'company' => ['required', 'in:gsu,ru,uc'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $company = strtoupper($validated['company']);

        try {
            $reportData = $reportService->buildReportData(
                $company,
                $validated['start_date'],
                $validated['end_date'],
            );

            $reportData['company'] = $company;
            $printedBy = trim((string) $request->input('printed_by', ''));
            if ($printedBy !== '') {
                $reportData['printed_by'] = $printedBy;
            }
        } catch (RuntimeException $exception) {
            return back()->withErrors(['report' => $exception->getMessage()])->withInput();
        }

        $pdf = $pdfGenerator->render('ascends.shared.general_ledger.journal_details.laporan_laba_rugi_gsu.pdf-2', [
            'company' => $company,
            'reportData' => $reportData,
            'generatedAt' => now(),
            'pdf_format' => 'A4',
            'pdf_orientation' => 'portrait',
            'pdf_simple_tables' => false,
            'pdf_column_count' => 6,
        ]);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Journal Details - Laporan Laba Rugi 2 ('.$company.').pdf"',
        ]);
    }
}
