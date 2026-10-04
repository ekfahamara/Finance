<?php

namespace App\Http\Controllers;

use App\Actions\CollectingGaji\GenerateCollectingGajiPdfAction;
use App\Services\CollectingGajiService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CollectingGajiPdfController extends Controller
{
    public function __construct(
        private readonly CollectingGajiService $service,
        private readonly GenerateCollectingGajiPdfAction $pdfAction,
    ) {}

    public function preview(Request $request): Response
    {
        $token = (string) $request->query('token');

        if ($token !== '') {
            /** @var array{pdf: string, filename: string}|null $cached */
            $cached = cache()->get("collecting_gaji_pdf_{$token}");

            if ($cached !== null) {
                $pdfBinary = base64_decode($cached['pdf']);
                
                return response($pdfBinary, 200, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="'.$cached['filename'].'"',
                    'Cache-Control' => 'no-store, no-cache, must-revalidate',
                ]);
            }
        }

        $tanggalProsesGaji = (string) $request->query('tanggalProsesGaji');

        if ($tanggalProsesGaji === '') {
            abort(404, 'Data preview PDF tidak ditemukan atau sesi preview telah kedaluwarsa.');
        }

        $nomorBukti = $request->query('nomorBukti') ? (string) $request->query('nomorBukti') : null;
        $bankKas = $request->query('bankKas') ? (string) $request->query('bankKas') : null;
        $lokasi = $request->query('lokasi') ? (string) $request->query('lokasi') : null;
        $jenisPrint = (string) ($request->query('jenisPrint') ?: 'rincian');
        $otorisatorNIK = $request->query('otorisatorNIK') ? (string) $request->query('otorisatorNIK') : null;
        $originatorNIK = $request->query('originatorNIK') ? (string) $request->query('originatorNIK') : null;

        $daftarOtorisator = $this->service->getOtorisator();
        $daftarOriginator = $this->service->getOriginator();

        $otorisator = collect($daftarOtorisator)->firstWhere('nik', $otorisatorNIK);
        $otorisatorNama = $otorisator['nama'] ?? '';

        $originator = collect($daftarOriginator)->firstWhere('nik', $originatorNIK);
        $originatorNama = $originator['nama'] ?? '';

        $rekap = $this->service->getRekapReactive(
            tanggalProsesGaji: $tanggalProsesGaji,
            noBukti: $nomorBukti,
            bankKas: $bankKas,
            lokasi: $lokasi,
        );

        $out = $this->pdfAction->handle(
            filter: [
                'tanggalProsesGaji' => $tanggalProsesGaji,
                'bankKas' => $bankKas,
                'lokasi' => $lokasi,
                'nomorBukti' => $nomorBukti,
            ],
            rekapCostCenter: $rekap['rows'],
            jenisPrint: $jenisPrint,
            otorisatorNIK: $otorisatorNIK,
            otorisatorNama: $otorisatorNama,
            originatorNIK: $originatorNIK,
            originatorNama: $originatorNama,
            daftarOtorisator: $daftarOtorisator,
            printedBy: auth()->user()?->name ?? 'SYSTEM',
        );

        return response($out['pdf'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$out['filename'].'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function download(Request $request): StreamedResponse
    {
        $token = (string) $request->query('token');

        if ($token !== '') {
            /** @var array{pdf: string, filename: string}|null $cached */
            $cached = cache()->get("collecting_gaji_pdf_{$token}");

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
