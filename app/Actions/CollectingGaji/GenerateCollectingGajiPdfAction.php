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
     * TTD: Disiapkan (Originator) | Diverifikasi (Otorisator) | Disetujui (TMOWNER TR6).
     *
     * @param  array{tanggalProsesGaji: string, bankKas: ?string, lokasi: ?string, nomorBukti: ?string}  $filter
     * @param  array<int, array<string, mixed>>  $rekapCostCenter
     * @return array{judul: string, judulLines: array<int, string>, info: array{bankNama: string, disiapkan: string, diverifikasi: string, disetujui: string}, rows: array<int, array<string, mixed>>, grup_bank: array<int, array<string, mixed>>, jenis: string, filename: string, pdf: string}
     */
    public function handle(
        array $filter,
        array $rekapCostCenter,
        string $jenisPrint,
        ?string $otorisatorNIK,
        ?string $otorisatorNama,
        ?string $originatorNIK,
        ?string $originatorNama,
        ?string $disetujuiNIK,
        ?string $disetujuiNama,
    ): array {
        $eselonNames = $this->service->getEselonNameMap();

        /*
         * Bank tidak dipilih = semua bank tercetak; rekap yang dikirim Page
         * sudah dipecah per bank (grupkanBank), bukan di-regroup di sini.
         * Bank dipilih -> jalur tunggal, grup kosong dan Blade memakai jalur lama.
         */
        $multiBank = blank($filter['bankKas']);

        $rows = [];
        $grupBank = [];

        if ($multiBank) {
            $grupBank = $jenisPrint === 'rekap'
                ? $this->service->buildRekapPdfRowsPerBank($rekapCostCenter, $eselonNames)
                : $this->service->buildRincianPdfRowsPerBank($filter, $rekapCostCenter);

            $bankNama = CollectingGajiService::bankGroupLabel();
        } else {
            $rows = $jenisPrint === 'rekap'
                ? $this->service->buildRekapPdfRows($rekapCostCenter, $eselonNames)
                : $this->service->buildRincianPdfRows($filter, $rekapCostCenter);

            $bankNama = trim((string) $filter['bankKas']);
        }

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

        if ($multiBank) {
            foreach ($grupBank as &$grup) {
                $lines = $judulLines;
                $lines[1] = 'VIA '.$grup['bank'];

                $grup['judul_lines'] = $lines;
                $grup['judul'] = implode(' ', $lines)
                    .($jenisPrint === 'rincian' ? ' - RINCIAN PER NIK' : '');
            }

            unset($grup);
        }

        $info = [
            'bankNama' => $bankNama,
            // TTD FD: Disiapkan = Originator, Diverifikasi = Otorisator, Disetujui = TR6.
            'disiapkan' => $originatorNIK.' - '.$originatorNama,
            'diverifikasi' => $otorisatorNIK.' - '.$otorisatorNama,
            'disetujui' => $disetujuiNIK.' - '.$disetujuiNama,
        ];

        $filename = sprintf(
            'Collecting_Gaji_%s_%s_%s_%s.pdf',
            $carbon->format('Ymd'),
            filled($filter['bankKas'] ?? null) ? $filter['bankKas'] : 'ALL',
            $filter['lokasi'] ?? 'ALL',
            $jenisPrint
        );

        $pdfContent = Pdf::loadView('pdf.collecting-gaji', [
            'judulLines' => $judulLines,
            'judul' => $judul,
            'info' => $info,
            'rows' => $rows,
            'grup_bank' => $grupBank,
            'jenis' => $jenisPrint,
        ])
            ->setPaper('a4', 'portrait')
            ->output();

        return [
            'judul' => $judul,
            'judulLines' => $judulLines,
            'info' => $info,
            'rows' => $rows,
            'grup_bank' => $grupBank,
            'jenis' => $jenisPrint,
            'filename' => $filename,
            'pdf' => $pdfContent,
        ];
    }

    /**
     * Bangun PDF lalu simpan ke cache dengan token acak. Satu-satunya jalur
     * pembuatan preview (dipakai Page modal); PDF disimpan base64 agar
     * request berikutnya tidak perlu mengirim filter lewat query string.
     *
     * @param  array{tanggalProsesGaji: string, bankKas: ?string, lokasi: ?string, nomorBukti: ?string}  $filter
     * @param  array<int, array<string, mixed>>  $rekapCostCenter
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
        ?string $disetujuiNIK,
        ?string $disetujuiNama,
    ): array {
        $out = $this->handle(
            $filter,
            $rekapCostCenter,
            $jenisPrint,
            $otorisatorNIK,
            $otorisatorNama,
            $originatorNIK,
            $originatorNama,
            $disetujuiNIK,
            $disetujuiNama,
        );

        $token = (string) Str::uuid();

        cache()->put(self::CACHE_PREFIX.$token, [
            'pdf' => base64_encode($out['pdf']),
            'filename' => $out['filename'],
        ], now()->addMinutes(self::CACHE_TTL_MINUTES));

        return [
            'token' => $token,
            // Fragment #zoom=page-width dibaca viewer PDF, tidak ke server.
            'previewUrl' => route('collecting-gaji.preview-pdf', ['token' => $token]).'#zoom=page-width',
            'downloadUrl' => route('collecting-gaji.download-pdf', ['token' => $token]),
            'filename' => $out['filename'],
            'pdf' => $out['pdf'],
        ];
    }
}
