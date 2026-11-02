<?php

namespace App\Actions\PembayaranGaji;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;

final class GeneratePembayaranGajiPdfAction
{
    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $rincianGaji
     * @param  array<string, mixed>  $formNotaTransfer
     * @return array{judul: string, info: array<string, string>, rows: array<int, array<string, mixed>>, total: array<string, float>, filename: string, pdf: string}
     */
    public function handle(
        array $data,
        array $rincianGaji,
        array $formNotaTransfer,
        float $totalPembayaran,
        string $printedBy,
    ): array {
        $tglBukti = $data['tgl_bukti_media'] ?? now()->toDateString();
        $tglProses = $data['tgl_proses'] ?? '-';
        $noBuktiMedia = $data['no_bukti_media'] ?? '-';
        $prefix = $data['no_bukti_media_prefix'] ?? 'KU0000';
        $bankKode = $data['bank_kode'] ?? '-';

        $carbon = Carbon::parse((string) $tglBukti);

        $rows = [];
        $no = 1;
        $totalBesar = 0.0;
        $totalPotongan = 0.0;
        $totalBayar = 0.0;

        foreach ($rincianGaji as $row) {
            $besar = (float) ($row['besar_gaji'] ?? 0);
            $potongan = (float) ($row['potongan'] ?? 0);
            $bayar = (float) ($row['jumlah_dibayar'] ?? ($besar - $potongan));

            $totalBesar += $besar;
            $totalPotongan += $potongan;
            $totalBayar += $bayar;

            $rows[] = [
                'no' => $no++,
                'unit_org' => $row['unit_org'] ?? '-',
                'nama_unit' => $row['nama_unit'] ?? '-',
                'via' => $row['via'] ?? $bankKode,
                'besar_gaji' => $besar,
                'potongan' => $potongan,
                'jumlah_dibayar' => $bayar,
            ];
        }

        if ($totalPembayaran <= 0) {
            $totalPembayaran = $totalBayar;
        }

        // Pecah rincian menjadi maksimal 10 baris per halaman.
        $pages = array_chunk($rows, 10);

        // Tetap tampilkan total dan tanda tangan jika tidak ada rincian.
        if (empty($pages)) {
            $pages = [[]];
        }

        $jenisLabel = ($formNotaTransfer['jenis_transfer'] ?? 'TRA') === 'TRA'
            ? 'TRA (Kawat / Cable Transfer)'
            : 'TRB (Surat / Mail Transfer)';

        $info = [
            'judul' => 'BUKTI PEMBAYARAN GAJI',
            'perusahaan' => 'PT DIRGANTARA INDONESIA (PERSERO)',
            'direktorat' => 'DIREKTORAT KEUANGAN, MANAJEMEN RISIKO & SDM',
            'divisi' => 'DIVISI PERBENDAHARAAN / CASHOUT (KAS KELUAR)',
            'no_bukti_media' => $noBuktiMedia,
            'prefix' => $prefix,
            'tgl_bukti' => $carbon->translatedFormat('d F Y'),
            'tgl_proses' => $tglProses,
            'uraian' => $data['uraian_pembayaran'] ?? 'Pembayaran Gaji Karyawan',
            'cara' => $data['cara_pembayaran'] ?? 'TRF',
            'rek_bayar_no' => $data['rek_bayar_no'] ?? '-',
            'rek_bayar_nama' => $data['rek_bayar_nama'] ?? '-',
            'bank_tujuan' => $data['bank_tujuan'] ?? $data['bank_nama'] ?? '-',
            'no_giro' => $data['no_giro_cek'] ?? '-',
            'pj_nama' => $data['pj_nama'] ?? 'Penanggung Jawab Gaji',
            'pj_kode' => $data['pj_kode'] ?? '130008',
            'jenis_transfer' => $jenisLabel,
            'biaya_bank' => $formNotaTransfer['biaya_bank'] ?? 'BENEFICIARY',
            'berita' => $formNotaTransfer['berita_penerima'] ?? '-',
            'rekening_an' => $formNotaTransfer['rekening_an'] ?? '-',
            'nama_penerima' => $formNotaTransfer['nama_penerima'] ?? '-',
            'alamat_penerima' => $formNotaTransfer['alamat_penerima'] ?? '-',
            'no_rekening' => $formNotaTransfer['no_rekening'] ?? '-',
            'bank_penerima' => $formNotaTransfer['nama_alamat_bank'] ?? '-',
            'otorisator' => trim(($formNotaTransfer['operator_nik'] ?? '').' - '.($formNotaTransfer['operator_nama'] ?? ''), ' -') ?: '-',
            'otorisator_jabatan' => $formNotaTransfer['operator_jabatan'] ?? '-',
            'originator' => trim(($formNotaTransfer['originator_nik'] ?? '').' - '.($formNotaTransfer['originator_nama'] ?? ''), ' -') ?: '-',
            'printedBy' => $printedBy,
            'printedAt' => now('Asia/Jakarta')->format('d/m/Y H:i'),
        ];

        $filename = sprintf(
            'Bukti_Gaji_%s_%s_%s.pdf',
            str_replace('-', '', (string) $tglProses),
            preg_replace('/[^A-Za-z0-9]+/', '', (string) $bankKode) ?: 'ALL',
            preg_replace('/[^A-Za-z0-9]+/', '', (string) $noBuktiMedia) ?: 'DRAFT'
        );

        $total = [
            'besar_gaji' => $totalBesar,
            'potongan' => $totalPotongan,
            'jumlah_dibayar' => $totalPembayaran,
        ];

        $pdfContent = Pdf::loadView('pdf.pembayaran-gaji', [
            'info' => $info,
            'rows' => $rows,
            'pages' => $pages,
            'total' => $total,
        ])
            ->setPaper('a4', 'portrait')
            ->output();

        return [
            'judul' => $info['judul'],
            'info' => $info,
            'rows' => $rows,
            'total' => $total,
            'filename' => $filename,
            'pdf' => $pdfContent,
        ];
    }
}