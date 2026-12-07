<?php

namespace App\Http\Middleware;

use App\Services\PdfGenerator;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Ascend's batch print window only understands a PDF stream. Turn the API's
 * 422 JSON (missing/empty/invalid XML) into a printable PDF explanation so the
 * operator sees the real cause instead of "remote server returned 422".
 */
class RenderAscendsErrorPdf
{
    public function __construct(private PdfGenerator $pdfGenerator) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->is('api/internal/ascends/*') || $response->getStatusCode() !== 422) {
            return $response;
        }

        try {
            $pdf = $this->pdfGenerator->render('ascends.shared.report_error', [
                'detail' => $this->errorDetail($response),
                'reportPath' => $request->path(),
                'pdf_format' => 'A4',
                'pdf_orientation' => 'portrait',
                'pdf_disable_cache' => true,
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return $response;
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Informasi Laporan.pdf"',
        ]);
    }

    private function errorDetail(Response $response): string
    {
        $payload = json_decode((string) $response->getContent(), true);

        if (! is_array($payload)) {
            return '';
        }

        $detail = trim((string) ($payload['message'] ?? ''));
        $errors = $payload['errors'] ?? null;

        if (is_array($errors) && $errors !== []) {
            $first = reset($errors);
            $first = is_array($first) ? reset($first) : $first;

            if (is_string($first) && trim($first) !== '') {
                $detail = $detail === '' ? trim($first) : $detail.' '.trim($first);
            }
        }

        return $detail;
    }
}
