<?php

namespace App\Actions\PembayaranGaji;

use App\Support\Terbilang;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;

final class GeneratePembayaranGajiPdfAction
{
    public const KODE_ORGANISASI_TAMPIL = 'AC000';

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $rincianGaji
     * @param  array<string, mixed>  $formNotaTransfer
     * @return array{judul: string, info: array<string, mixed>, rows: array<int, array<string, mixed>>, total: array<string, float>, filename: string, template: string, pdf: string}
     */
    public function handle(
        array $data,
        array $rincianGaji,
        array $formNotaTransfer,
        float $totalPembayaran,
        string $printedBy,
    ): array {
        $out = $this->buildPrintData(
            $data,
            $rincianGaji,
            $formNotaTransfer,
            $totalPembayaran,
            $printedBy,
        );

        $out['pdf'] = Pdf::loadView($out['template'], [
            'info' => $out['info'],
            'rows' => $out['rows'],
            'total' => $out['total'],
        ])
            ->setPaper('a4', 'portrait')
            ->output();

        return $out;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $rincianGaji
     * @param  array<string, mixed>  $formNotaTransfer
     * @return array{judul: string, info: array<string, mixed>, rows: array<int, array<string, mixed>>, total: array<string, float>, filename: string, template: string}
     */
    public function buildPrintData(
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
        $isTransfer = strtoupper(trim((string) ($data['cara_pembayaran'] ?? ''))) === 'TRF';

        $carbon = Carbon::parse((string) $tglBukti);
        $printedNow = now('Asia/Jakarta');

        $nomorDokumen = trim((string) $noBuktiMedia) !== '' && $noBuktiMedia !== '-'
            ? $prefix.' - '.$noBuktiMedia
            : $prefix;

        $nomorBukti = trim((string) ($data['nomor_bukti'] ?? ''));
        $nomorTransaksi = $nomorBukti !== ''
            ? self::KODE_ORGANISASI_TAMPIL.' - '.$nomorBukti
            : self::KODE_ORGANISASI_TAMPIL;

        $namaOtorisator = trim((string) ($formNotaTransfer['operator_nama'] ?? ''));
        $nikOtorisator = trim((string) ($formNotaTransfer['operator_nik'] ?? ''));
        $dibayarkanKepada = $namaOtorisator !== ''
            ? $namaOtorisator.($nikOtorisator !== '' ? ' ('.$nikOtorisator.')' : '')
            : ($nikOtorisator !== '' ? $nikOtorisator : '-');

        $totalBesar = 0.0;
        $totalPotongan = 0.0;
        $totalBayar = 0.0;
        $coaCodes = [];
        $detailRows = [];
        $no = 1;

        foreach ($rincianGaji as $row) {
            $besar = (float) ($row['besar_gaji'] ?? 0);
            $potongan = (float) ($row['potongan'] ?? 0);
            $bayar = (float) ($row['jumlah_dibayar'] ?? ($besar - $potongan));

            $totalBesar += $besar;
            $totalPotongan += $potongan;
            $totalBayar += $bayar;

            $coa = trim((string) ($row['c_cost'] ?? ''));
            if ($coa !== '') {
                $coaCodes[] = $coa;
            }

            $detailRows[] = [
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

        $coaGabungan = collect($coaCodes)->unique()->implode(', ') ?: '-';
        $uraianRincian = $data['uraian_pembayaran'] ?? 'Pembayaran Gaji Karyawan';

        $summaryRows = [[
            'no' => 1,
            'unit_org' => 'TERLAMPIR',
            'nama_unit' => 'TERLAMPIR',
            'via' => $bankKode,
            'besar_gaji' => $totalBesar,
            'potongan' => $totalPotongan,
            'jumlah_dibayar' => $totalBayar,
            'nomor_ref' => 'TERLAMPIR',
            'coa' => $coaGabungan,
            'uraian' => $uraianRincian,
            'nilai_transaksi' => $totalPembayaran,
            'kurs' => 'IDR',
            'jumlah' => $totalPembayaran,
        ]];

        $rows = $isTransfer ? $detailRows : $summaryRows;

        $jenisTransfer = strtoupper(
            trim($formNotaTransfer['jenis_transfer'] ?? 'TRA')
        );

        $jumlahTerbilang = Terbilang::rupiah($totalPembayaran);

        $tanggalTransaksi = ($tglProses !== '-' && filled($tglProses))
            ? Carbon::parse((string) $tglProses)->format('d-m-Y')
            : '-';

        $kodePon = collect([
            $data['pon_no'] ?? null,
            $data['pon_seq'] ?? null,
            $data['pon_sub'] ?? null,
            $data['pon_ket'] ?? null,
        ])
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->implode(' ');

        $buktiPendukung = collect($rincianGaji)
            ->pluck('i_inv_gaji')
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $rekSumber = trim((string) ($data['rek_bayar_no'] ?? '')) ?: '-';

        $info = [
            'judul' => $isTransfer ? 'BUKTI PEMBAYARAN GAJI' : 'BUKTI KAS/BANK PENGELUARAN',
            'perusahaan' => 'PT DIRGANTARA INDONESIA (PERSERO)',
            'direktorat' => 'DIREKTORAT KEUANGAN, MANAJEMEN RISIKO & SDM',
            'divisi' => 'DIVISI PERBENDAHARAAN / CASHOUT (KAS KELUAR)',
            'no_bukti_media' => $noBuktiMedia,
            'prefix' => $prefix,

            // Identitas Nota
            'no_nota' => $noBuktiMedia,

            // Kode Organisasi
            'kode_organisasi' => trim((string) ($data['no_bukti_media_prefix'] ?? '')) ?: '-',

            // Nomor PON
            'pon_no' => trim(implode('-', array_filter([
                $data['pon_no'] ?? '',
                $data['pon_seq'] ?? '',
                $data['pon_sub'] ?? '',
            ], fn ($value) => $value !== ''))),
            'pon_pgm' => trim((string) ($data['pon_no'] ?? '')) ?: '-',
            'pon_pgm_sub' => trim((string) ($data['pon_seq'] ?? '')) ?: '-',
            'pon_pgm_versi' => trim((string) ($data['pon_sub'] ?? '')) ?: '-',

            // Lampiran
            'lampiran' => $data['lampiran'] ?? '',
            'cabang_tujuan' => trim((string) ($data['cabang_tujuan'] ?? '')),
            'valuta' => trim((string) ($data['rek_val'] ?? '')) ?: 'IDR',
            'kode_form' => 'KU_TRF02',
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
            'jenis_transfer' => $jenisTransfer,
            'biaya_bank' => $formNotaTransfer['biaya_bank'] ?? 'BENEFICIARY',
            'berita' => $formNotaTransfer['berita_penerima'] ?? '-',
            'rekening_an' => $formNotaTransfer['rekening_an'] ?? '-',
            'nama_penerima' => $formNotaTransfer['nama_penerima'] ?? '-',
            'alamat_penerima' => $formNotaTransfer['alamat_penerima'] ?? '-',
            'no_rekening' => $formNotaTransfer['no_rekening'] ?? '-',
            'bank_penerima' => $formNotaTransfer['nama_alamat_bank'] ?? '-',
            'bank_koresponden' => $formNotaTransfer['bank_koresponden'] ?? '-',
            'otorisator' => trim(($formNotaTransfer['operator_nik'] ?? '').' - '.($formNotaTransfer['operator_nama'] ?? ''), ' -') ?: '-',
            'otorisator_nama' => $namaOtorisator !== '' ? $namaOtorisator : '-',
            'otorisator_jabatan' => $formNotaTransfer['operator_jabatan'] ?? '-',
            'originator' => trim(($formNotaTransfer['originator_nik'] ?? '').' - '.($formNotaTransfer['originator_nama'] ?? ''), ' -') ?: '-',
            'originator_nama' => filled($formNotaTransfer['originator_nama'] ?? null) ? $formNotaTransfer['originator_nama'] : '-',
            'operator_nama' => $formNotaTransfer['operator_nama'] ?? '-',
            'operator_jabatan' => $formNotaTransfer['operator_jabatan'] ?? '-',
            'originator_jabatan' => $formNotaTransfer['originator_jabatan'] ?? '-',
            'nomor' => $nomorDokumen,
            'nomor_transaksi' => $nomorTransaksi,
            'tanggal_transaksi' => $tanggalTransaksi,
            'tanggal_pembayaran' => $carbon->format('d-m-Y'),
            'kode_pon' => $kodePon !== '' ? $kodePon : '-',
            'dibayarkan_kepada' => $dibayarkanKepada,
            'uang_sejumlah' => $totalPembayaran,
            'terbilang' => $jumlahTerbilang,
            'untuk_keperluan' => $data['uraian_pembayaran'] ?? 'Pembayaran Gaji Karyawan',
            'bukti_pendukung' => $buktiPendukung,
            'cara_pembayaran' => $data['cara_pembayaran'] ?? 'TRF',
            'cek_giro' => filled($data['no_giro_cek'] ?? null) ? $data['no_giro_cek'] : '-',
            'rek_sumber' => $rekSumber,
            'rek_debit' => $rekSumber,
            'jumlah_terbilang' => $jumlahTerbilang,
            'printedBy' => $printedBy,
            'printedAt' => $printedNow->format('d/m/Y H:i'),
            'tanggal_cetak' => $printedNow->format('d-m-Y'),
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

        $template = $isTransfer ? 'pdf.nota-transfer' : 'pdf.pembayaran-gaji';

        return [
            'judul' => $info['judul'],
            'info' => $info,
            'rows' => $rows,
            'total' => $total,
            'filename' => $filename,
            'template' => $template,
        ];
    }
}
