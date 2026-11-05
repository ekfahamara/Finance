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
        $cached = $this->resolveCachedPdf((string) $request->query('token'));

        /*
         * Tanpa token yang valid tidak ada regenerasi: alur modal selalu
         * bertoken. URL manual / sesi kedaluwarsa langsung 404.
         */
        abort_if($cached === null, 404, 'Data preview PDF tidak ditemukan atau sesi preview telah kedaluwarsa.');

        return $this->inlinePdfResponse(
            base64_decode($cached['pdf']),
            $cached['filename'],
        );
    }

    public function download(Request $request): StreamedResponse
    {
        $cached = $this->resolveCachedPdf((string) $request->query('token'));

        abort_if($cached === null, 404, 'File download tidak ditemukan atau sesi telah kedaluwarsa.');

        return response()->streamDownload(
            fn () => print (base64_decode($cached['pdf'])),
            $cached['filename'],
            ['Content-Type' => 'application/pdf']
        );
    }

    /**
     * Ambil PDF hasil preview dari cache berdasarkan token.
     *
     * @return array{pdf: string, filename: string}|null
     */
    private function resolveCachedPdf(string $token): ?array
    {
        if ($token === '') {
            return null;
        }

        /** @var array{pdf: string, filename: string}|null $cached */
        $cached = cache()->get(GenerateCollectingGajiPdfAction::CACHE_PREFIX.$token);

        return $cached;
    }

    private function inlinePdfResponse(string $pdfBinary, string $filename): Response
    {
        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
