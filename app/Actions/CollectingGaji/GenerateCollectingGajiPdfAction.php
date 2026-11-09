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
         * Cetak selalu dipecah per kode + bank + lokasi. Bank/lokasi yang
         * tidak dipilih memakai nilai tiap baris; yang dipilih menjadi nilai
         * tetap semua grup. Jika hanya terbentuk satu grup, layout satu
         * lembar lama dipertahankan agar tidak berubah.
         */
        $perBank = blank($filter['bankKas']);
        $perLokasi = blank($filter['lokasi']);

        $grupCetak = $jenisPrint === 'rekap'
            ? $this->service->buildRekapPdfRowsPerGroup(
                $rekapCostCenter,
                $eselonNames,
                $perBank,
                $perLokasi,
                $filter['bankKas'] ?? null,
                $filter['lokasi'] ?? null,
                perKode: true,
            )
            : $this->service->buildRincianPdfRowsPerGroup(
                $filter,
                $rekapCostCenter,
                $perBank,
                $perLokasi,
                perKode: true,
            );

        $grouped = count($grupCetak) > 1;

        $rows = [];
        $grupBank = [];

        if ($grouped) {
            $grupBank = $grupCetak;
        } else {
            $rows = $grupCetak[0]['rows'] ?? [];
        }

        $grupTunggal = $grupCetak[0] ?? null;

        $bankNama = ! $grouped && filled($grupTunggal['bank'] ?? null)
            ? trim((string) $grupTunggal['bank'])
            : ($perBank
                ? CollectingGajiService::bankGroupLabel()
                : trim((string) $filter['bankKas']));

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

        $lokasiJudul = trim((string) ($filter['lokasi'] ?? ''));

        if ($lokasiJudul === '' && ! $grouped) {
            $lokasiJudul = trim((string) ($grupTunggal['lokasi'] ?? ''));
        }

        $lokasiJudul = $lokasiJudul !== '' ? $lokasiJudul : '-';

        $judulLines = [
            'REKAPITULASI PEMBAYARAN '.$eCost,
            'VIA '.$bankNama,
            '('.$lokasiJudul.')',
            'BULAN '.strtoupper($this->service->bulanIndonesia((int) $carbon->format('n'))).' TAHUN '.$carbon->format('Y'),
        ];

        $judul = implode(' ', $judulLines);

        if ($jenisPrint === 'rincian') {
            $judul .= ' - RINCIAN PER NIK';
        }

        if ($grouped) {
            foreach ($grupBank as &$grup) {
                $lines = $judulLines;

                if ($grup['kode_raw'] !== '') {
                    $lines[0] = 'REKAPITULASI PEMBAYARAN '.$grup['kode'];
                }

                if ($perBank) {
                    $lines[1] = 'VIA '.$grup['bank'];
                }

                if ($perLokasi) {
                    $lokasiGrup = trim($grup['lokasi']);
                    $lines[2] = '('.(($lokasiGrup !== '') ? $lokasiGrup : '-').')';
                }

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
