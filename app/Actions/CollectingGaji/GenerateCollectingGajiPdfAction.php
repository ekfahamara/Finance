<?php

namespace App\Actions\CollectingGaji;

use App\Services\CollectingGajiService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;

final class GenerateCollectingGajiPdfAction
{
    public function __construct(
        private readonly CollectingGajiService $service,
    ) {}

    /**
     * @param  array{tanggalProsesGaji: string, bankKas: ?string, lokasi: ?string, nomorBukti: ?string}  $filter
     * @param  array<int, array<string, mixed>>  $rekapCostCenter
     * @param  array<int, array{nik: string, nama: string, jabatan: string}>  $daftarOtorisator
     * @return array{judul: string, info: array<string, string>, rows: array<int, array<string, mixed>>, jenis: string, filename: string, pdf: string}
     */
    public function handle(
        array $filter,
        array $rekapCostCenter,
        string $jenisPrint,
        ?string $otorisatorNIK,
        ?string $otorisatorNama,
        ?string $originatorNIK,
        ?string $originatorNama,
        array $daftarOtorisator,
        string $printedBy,
    ): array {
        $eselonNames = $this->service->getEselonNameMap();

        if ($jenisPrint === 'rekap') {
            $rows = $this->service->buildRekapPdfRows($rekapCostCenter, $eselonNames);
        } else {
            $rows = $this->service->buildRincianPdfRows($filter, $rekapCostCenter);
        }

        $bankNama = CollectingGajiService::bankFullName($filter['bankKas']);

        $carbon = Carbon::parse((string) $filter['tanggalProsesGaji']);

        $judul = 'REKAPITULASI PEMBAYARAN VIA '
            .$bankNama
            .' ('.($filter['lokasi'] ?? '-').')'
            .' BULAN '.$carbon->format('m')
            .' TAHUN '.$carbon->format('Y');

        if ($jenisPrint !== 'rincian') {
            // judul rekap tanpa embel-embel
        } else {
            $judul .= ' - RINCIAN PER NIK';
        }

        $otorisatorJabatan = collect($daftarOtorisator)
            ->firstWhere('nik', $otorisatorNIK)['jabatan'] ?? '-';

        $info = [
            'judul' => $judul,
            'periode' => $this->service->namaBulanIndonesia((string) $filter['tanggalProsesGaji']),
            'tanggal' => $carbon->format('d/m/Y'),
            'noBukti' => $filter['nomorBukti'] ?? '-',
            'bank' => ($filter['bankKas'] ?? '-').' - '.$bankNama,
            'lokasi' => $filter['lokasi'] ?? '-',
            'otorisator' => $otorisatorNIK.' - '.$otorisatorNama.' ('.$otorisatorJabatan.')',
            'originator' => $originatorNIK.' - '.$originatorNama,
            'printedBy' => $printedBy,
            'printedAt' => now('Asia/Jakarta')->format('d/m/Y H:i'),
        ];

        $filename = sprintf(
            'Collecting_Gaji_%s_%s_%s_%s.pdf',
            $carbon->format('Ymd'),
            $filter['bankKas'] ?? 'ALL',
            $filter['lokasi'] ?? 'ALL',
            $jenisPrint
        );

        $pdfContent = Pdf::loadView('pdf.collecting-gaji', [
            'judul' => $judul,
            'info' => $info,
            'rows' => $rows,
            'jenis' => $jenisPrint,
        ])
            ->setPaper('a4', 'portrait')
            ->output();

        return [
            'judul' => $judul,
            'info' => $info,
            'rows' => $rows,
            'jenis' => $jenisPrint,
            'filename' => $filename,
            'pdf' => $pdfContent,
        ];
    }
}
