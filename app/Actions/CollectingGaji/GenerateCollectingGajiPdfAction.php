<?php

declare(strict_types=1);

namespace App\Actions\CollectingGaji;

use App\Services\CollectingGajiService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

final class GenerateCollectingGajiPdfAction
{
    public const CACHE_PREFIX = 'collecting_gaji_pdf_';

    public const CACHE_TTL_MINUTES = 30;

    public function __construct(
        private readonly CollectingGajiService $service,
    ) {}

    /**
     * Cetak Rekapitulasi FD:
     * REKAPITULASI PEMBAYARAN <e_cost> VIA <bank> (<lokasi>)
     * BULAN <MM> TAHUN <YYYY>
     *
     * TTD: Disiapkan (Originator) | Diverifikasi (Otorisator) | Disetujui (kosong).
     *
     * @param  array{tanggalProsesGaji: string, bankKas: ?string, lokasi: ?string, nomorBukti: ?string}  $filter
     * @param  array<int, array<string, mixed>>  $rekapCostCenter
     * @param  array<int, array{nik: string, nama: string, jabatan: string}>  $daftarOtorisator
     * @return array{judul: string, judulLines: array<int, string>, info: array{bankNama: string, disiapkan: string, diverifikasi: string}, rows: array<int, array<string, mixed>>, jenis: string, filename: string, pdf: string}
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
    ): array {
        $eselonNames = $this->service->getEselonNameMap();

        if ($jenisPrint === 'rekap') {
            $rows = $this->service->buildRekapPdfRows($rekapCostCenter, $eselonNames);
        } else {
            $rows = $this->service->buildRincianPdfRows($filter, $rekapCostCenter);
        }

        $bankNama = CollectingGajiService::bankFullName($filter['bankKas']);

        $carbon = Carbon::parse((string) $filter['tanggalProsesGaji']);

        $eCost = $this->service->resolveECost(
            tanggalProsesGaji: (string) $filter['tanggalProsesGaji'],
            nomorBukti: $filter['nomorBukti'] ?? null,
            bankKas: $filter['bankKas'] ?? null,
            lokasi: $filter['lokasi'] ?? null,
            sudahAda: collect($rekapCostCenter)->isNotEmpty()
                && $this->service->isRekapFromTmempsalpay(
                    tanggalProsesGaji: (string) $filter['tanggalProsesGaji'],
                    nomorBukti: $filter['nomorBukti'] ?? null,
                    bankKas: $filter['bankKas'] ?? null,
                    lokasi: $filter['lokasi'] ?? null,
                ),
        );

        $judulLines = [
            'REKAPITULASI PEMBAYARAN '.$eCost,
            'VIA '.$bankNama,
            '('.($filter['lokasi'] ?? '-').')',
            'BULAN '.strtoupper($this->service->bulanIndonesia((int) $carbon->format('n'))).' TAHUN '.$carbon->format('Y'),
        ];

        $judul = implode(' ', $judulLines);

        if ($jenisPrint === 'rincian') {
            $judul .= ' - RINCIAN PER NIK';
        }

        $otorisatorJabatan = collect($daftarOtorisator)
            ->firstWhere('nik', $otorisatorNIK)['jabatan'] ?? '-';

        $info = [
            'bankNama' => $bankNama,
            // TTD FD: Disiapkan = Originator, Diverifikasi = Otorisator (tanpa duplikasi).
            'disiapkan' => $originatorNIK.' - '.$originatorNama,
            'diverifikasi' => $otorisatorNIK.' - '.$otorisatorNama.' ('.$otorisatorJabatan.')',
        ];

        $filename = sprintf(
            'Collecting_Gaji_%s_%s_%s_%s.pdf',
            $carbon->format('Ymd'),
            $filter['bankKas'] ?? 'ALL',
            $filter['lokasi'] ?? 'ALL',
            $jenisPrint
        );

        $pdfContent = Pdf::loadView('pdf.collecting-gaji', [
            'judulLines' => $judulLines,
            'judul' => $judul,
            'info' => $info,
            'rows' => $rows,
            'jenis' => $jenisPrint,
        ])
            ->setPaper('a4', 'portrait')
            ->output();

        return [
            'judul' => $judul,
            'judulLines' => $judulLines,
            'info' => $info,
            'rows' => $rows,
            'jenis' => $jenisPrint,
            'filename' => $filename,
            'pdf' => $pdfContent,
        ];
    }

    /**
     * Bangun PDF lalu simpan ke cache dengan token acak.
     *
     * Satu-satunya jalur pembuatan preview (dipakai Page modal).
     * PDF disimpan base64 agar request berikutnya tidak perlu
     * mengirim filter lewat query string.
     *
     * @param  array{tanggalProsesGaji: string, bankKas: ?string, lokasi: ?string, nomorBukti: ?string}  $filter
     * @param  array<int, array<string, mixed>>  $rekapCostCenter
     * @param  array<int, array{nik: string, nama: string, jabatan: string}>  $daftarOtorisator
     * @return array{token: string, previewUrl: string, downloadUrl: string, filename: string, pdf: string}
     */
    public function preparePreview(
        array $filter,
        array $rekapCostCenter,
        string $jenisPrint,
        ?string $otorisatorNIK,
        ?string $otorisatorNama,
        ?string $originatorNIK,
        ?string $originatorNama,
        array $daftarOtorisator,
    ): array {
        $out = $this->handle(
            $filter,
            $rekapCostCenter,
            $jenisPrint,
            $otorisatorNIK,
            $otorisatorNama,
            $originatorNIK,
            $originatorNama,
            $daftarOtorisator,
        );

        $token = (string) Str::uuid();

        cache()->put(self::CACHE_PREFIX.$token, [
            'pdf' => base64_encode($out['pdf']),
            'filename' => $out['filename'],
        ], now()->addMinutes(self::CACHE_TTL_MINUTES));

        return [
            'token' => $token,
            /*
             * Fragment #zoom=page-width hanya dibaca viewer PDF di browser
             * (tidak dikirim ke server): halaman langsung selebar container
             * tanpa zoom manual. Download dibiarkan bersih tanpa fragment.
             */
            'previewUrl' => route('collecting-gaji.preview-pdf', ['token' => $token]).'#zoom=page-width',
            'downloadUrl' => route('collecting-gaji.download-pdf', ['token' => $token]),
            'filename' => $out['filename'],
            'pdf' => $out['pdf'],
        ];
    }
}
