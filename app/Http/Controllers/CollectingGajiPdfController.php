<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CollectingGaji\GenerateCollectingGajiPdfAction;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CollectingGajiPdfController extends Controller
{
    public function preview(Request $request): Response
    {
        $token = (string) $request->query('token');

        if ($token !== '') {
            /** @var array{pdf: string, filename: string}|null $cached */
            $cached = cache()->get(GenerateCollectingGajiPdfAction::CACHE_PREFIX.$token);

            if ($cached !== null) {
                $pdfBinary = base64_decode($cached['pdf']);

                return $this->inlinePdfResponse($pdfBinary, $cached['filename']);
            }
        }

        /*
         * Tanpa token yang valid tidak ada regenerasi: alur modal selalu
         * bertoken. URL manual / sesi kedaluwarsa langsung 404.
         */
        abort(404, 'Data preview PDF tidak ditemukan atau sesi preview telah kedaluwarsa.');
    }

    private function inlinePdfResponse(string $pdfBinary, string $filename): Response
    {
        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function download(Request $request): StreamedResponse
    {
        $token = (string) $request->query('token');

        if ($token !== '') {
            /** @var array{pdf: string, filename: string}|null $cached */
            $cached = cache()->get(GenerateCollectingGajiPdfAction::CACHE_PREFIX.$token);

            if ($cached !== null) {
                $pdfBinary = base64_decode($cached['pdf']);

                return response()->streamDownload(
                    fn () => print ($pdfBinary),
                    $cached['filename'],
                    ['Content-Type' => 'application/pdf']
                );
            }
        }

        abort(404, 'File download tidak ditemukan atau sesi telah kedaluwarsa.');
    }
}
