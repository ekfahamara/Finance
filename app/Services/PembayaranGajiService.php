<?php

namespace App\Services;

use App\Models\TmCashout;
use App\Repositories\TmCashoutItemRepository;
use App\Repositories\TmCashoutRepository;
use App\Repositories\TmcohRepository;
use App\Repositories\TmempSalPayRepository;
use App\Repositories\TmgirocekRepository;
use App\Repositories\TmownerRepository;
use App\Repositories\TrbankRepository;
use App\Repositories\TrpaymentseqRepository;
use App\Repositories\TrpayRepository;
use App\Repositories\VempsalpaylistRepository;
use App\Repositories\VponRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PembayaranGajiService
{
    public function __construct(
        protected VempsalpaylistRepository $vempsalpaylistRepo,
        protected TmempSalPayRepository $tmempsalpayRepo,
        protected TrpaymentseqRepository $trpaymentseqRepo,
        protected TmCashoutRepository $cashoutRepo,
        protected TmCashoutItemRepository $cashoutItemRepo,
        protected VponRepository $vponRepo,
        protected TmcohRepository $tmcohRepo,
        protected TmgirocekRepository $tmgirocekRepo,
        protected TrpayRepository $trpayRepo,
        protected TmownerRepository $tmownerRepo,
        protected TrbankRepository $trbankRepo,
    ) {}

    /**
     * Mengambil daftar bukti gaji yang siap diproses.
     * Mengutamakan data VEMPSALPAYLIST (Query 04 FD) dengan fallback ke TMEMPSALPAY.
     */
    public function getDaftarBuktiGaji(
        ?string $tglDari = null,
        ?string $tglSampai = null,
        ?string $bank = null,
        ?string $namaBank = null,
        string $orgId = 'CO',
    ): Collection {
        if ($this->vempsalpaylistRepo->exists()) {
            return $this->vempsalpaylistRepo->getDaftarBuktiGaji($tglDari, $tglSampai, $bank, $namaBank, $orgId);
        }

        return $this->tmempsalpayRepo->getDaftarBuktiGajiFallback($tglDari, $tglSampai, $bank, $namaBank);
    }

    /**
     * Mengambil rincian gaji per unit organisasi untuk satu periode dan bank.
     * Sesuai Query 10 FD.
     */
    public function getRincianGaji(string $tglProsesGaji, string $bankGaji): Collection
    {
        return $this->tmempsalpayRepo->getRincianGaji($tglProsesGaji, $bankGaji);
    }

    /**
     * Mendapatkan nomor sequence berikutnya dari TRPAYMENTSEQ untuk preview No Bukti Media.
     */
    public function getPreviewNoBuktiMedia(
        string $dInvPayrecpt,
        string $orgId = 'CO',
        string $caraPembayaran = 'CHK'
    ): string {
        $prefix = strtoupper(trim($caraPembayaran)) === 'TRF'
            ? 'TR'
            : 'BB';

        return $this->trpaymentseqRepo->getNextSequence(
            $dInvPayrecpt,
            $orgId,
            $prefix
        );
    }

    /**
     * Mengambil daftar PON untuk modal lookup.
     * Sesuai Query 18 FD.
     */
    public function getLookupPon(?string $search = null): Collection
    {
        return $this->vponRepo->getLookupPon($search);
    }

    /**
     * Mengambil daftar Rekening Sumber Pembayaran untuk modal lookup.
     * Sesuai Query 22 FD.
     */
    public function getLookupRekeningBayar(?string $search = null): Collection
    {
        return $this->tmcohRepo->getLookupRekeningBayar($search);
    }

    /**
     * Mengambil daftar Giro / Cek yang siap cair.
     * Sesuai Query 23 FD.
     */
    public function getLookupGiroCek(?string $iBankAcct = null, ?string $search = null): Collection
    {
        return $this->tmgirocekRepo->getLookupGiroCek($iBankAcct, $search);
    }

    /**
     * Mengambil opsi cara pembayaran.
     * Sesuai Query 24 FD.
     */
    public function getCaraPembayaranOptions(): Collection
    {
        return $this->trpayRepo->getCaraPembayaranOptions();
    }

    /**
     * Mengambil penanggung jawab gaji.
     * Sesuai Query 26 FD.
     */
    public function getPenanggungJawabOptions(): Collection
    {
        return $this->tmownerRepo->getPenanggungJawabOptions();
    }

    /**
     * @return array<int, array{nik: string, nama: string, jabatan: string}>
     */
    public function getOtorisatorTransferOptions(): array
    {
        return $this->tmownerRepo->findOtorisator()
            ->map(fn ($item) => [
                'nik' => (string) ($item->i_emp_own1 ?? ''),
                'nama' => (string) ($item->n_emp_own1 ?? ''),
                'jabatan' => (string) ($item->e_pos_own1 ?? ''),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{nik: string, nama: string, jabatan: string}>
     */
    public function getOriginatorTransferOptions(): array
    {
        return $this->tmownerRepo->findOriginator()
            ->map(fn ($item) => [
                'nik' => (string) ($item->i_emp_own2 ?? ''),
                'nama' => (string) ($item->n_emp_own2 ?? ''),
                'jabatan' => (string) ($item->e_pos_own2 ?? ''),
            ])
            ->values()
            ->all();
    }

    /**
     * Mengambil daftar bank tujuan.
     * Sesuai Query 31 FD.
     */
    public function getBankTujuanOptions(?string $search = null): Collection
    {
        return $this->trbankRepo->getBankTujuanOptions($search);
    }

    /**
     * Memproses penyimpanan transaksi pembayaran gaji (Insert sesuai FD Point 33).
     */
    
public function createPembayaranGaji(
    array $data,
    array $rincianGaji,
    string $username
): TmCashout {
    if (empty($rincianGaji)) {
        throw new RuntimeException(
            'Rincian gaji belum dimuat atau kosong. Silakan pilih bukti gaji terlebih dahulu.'
        );
    }

    // 1. Validasi field yang memang digunakan kode form saat ini.
    $requiredFields = [
        'tgl_proses',
        'tgl_bukti_media',
        'no_bukti_media_prefix',
        'bank_kode',
        'rek_bayar_no',
        'rek_bayar_bank_kode',
        'rek_bayar_jenis_kode',
        'rek_val',
        'cara_pembayaran',
    ];

    foreach ($requiredFields as $field) {
        if (
            !isset($data[$field]) ||
            trim((string) $data[$field]) === ''
        ) {
            throw new RuntimeException(
                "Field {$field} wajib diisi."
            );
        }
    }

    // 2. Validasi rincian dan hitung total pembayaran.
    $totalJumlah = 0;

    foreach ($rincianGaji as $index => $item) {
        if (isset($item['jumlah_dibayar'])) {
            $nilaiBayar = $item['jumlah_dibayar'];
        } else {
            if (
                !isset($item['besar_gaji'], $item['potongan']) ||
                !is_numeric($item['besar_gaji']) ||
                !is_numeric($item['potongan'])
            ) {
                throw new RuntimeException(
                    'Data nominal gaji tidak valid pada rincian ke-'
                    . ($index + 1)
                );
            }

            $nilaiBayar =
                (float) $item['besar_gaji']
                - (float) $item['potongan'];
        }

        if (!is_numeric($nilaiBayar) || (float) $nilaiBayar < 0) {
            throw new RuntimeException(
                'Nominal pembayaran tidak valid pada rincian ke-'
                . ($index + 1)
            );
        }

        $totalJumlah += (float) $nilaiBayar;
    }

    // Validasi total pembayaran
    if ($totalJumlah <= 0) {
        throw new RuntimeException(
            'Total pembayaran harus lebih besar dari nol.'
        );
    }

    return DB::transaction(function () use (
        $data,
        $rincianGaji,
        $username,
        $totalJumlah
    ) {
        $orgId = $data['c_org_id'] ?? 'CO';
        $tglBukti = $data['tgl_bukti_media'];
        $orgPayrecpt = $data['no_bukti_media_prefix'];

        // 3. Generate nomor bukti melalui TRPAYMENTSEQ.
        $prefix = strtoupper(trim($data['cara_pembayaran'] ?? '')) === 'TRF'
            ? 'TR'
            : 'BB';

        $noBuktiMedia = $this->trpaymentseqRepo
            ->generateNextNoBukti($tglBukti, $orgId, $prefix);

        // 4. Insert header TMCASHOUT.
        $header = $this->cashoutRepo->create([
            'c_org_payrecpt' => $orgPayrecpt,
            'i_inv_payrecpt' => $noBuktiMedia,
            'c_inv_payrecpt' => 'MGJ',
            'd_inv_payrecpt' => $tglBukti,
            'e_inv_payrecpt' => $data['uraian_pembayaran']
                ?? 'Pembayaran Gaji Karyawan',
            'c_busassc' => $data['pj_kode'] ?? '130008',
            'i_emp' => '-',
            'c_jour_stat' => '-',
            'c_org_jour' => '-',
            'i_jour' => '-',
            'i_entry' => $username,
            'd_entry' => now(),
            'c_org_id' => $orgId,
            'c_cy_acct' => $data['rek_val'],
            'v_inv_payrecpt' => $totalJumlah,
        ]);

        // 5. Insert detail TMCASHOUTITEM.
        foreach ($rincianGaji as $item) {
            $nilaiBayar = (float) (
                $item['jumlah_dibayar']
                ?? (
                    (float) ($item['besar_gaji'] ?? 0)
                    - (float) ($item['potongan'] ?? 0)
                )
            );

            $this->cashoutItemRepo->create([
                'c_org_payrecpt' => $orgPayrecpt,
                'i_inv_payrecpt' => $noBuktiMedia,
                'c_org_ref' => $item['unit_org'] ?? null,
                'i_inv_payrecref' => $item['i_inv_gaji'] ?? null,
                'c_org_req' => $item['unit_org'] ?? null,
                'c_cost' => $item['c_cost'] ?? null,
                'c_inv_pay' => $item['c_emp_payloc'] ?? null,

                'i_inv_payckbglc' => $data['nomor_bukti'] ?? null,
                'd_inv' => $data['tgl_proses'] ?? null,

                'c_pay' => $data['cara_pembayaran'],
                'c_bank' => $data['rek_bayar_bank_kode'] ?? null,
                'i_bank_acct' => $data['rek_bayar_no'],

                // Dipertahankan sesuai kode awal.
                // Jangan diganti sebelum nama field form dikonfirmasi.
                'c_bank_accttype' => $data['rek_bayar_jenis_kode'] ?? null,

                'c_cy_acct' => $data['rek_val'],
                'c_pgm' => $data['pon_no'] ?? null,
                'c_pgm_sub' => $data['pon_sub'] ?? null,
                'c_pgm_ver' => $data['pon_seq'] ?? null,

                'c_cy' => 'IDR',
                'v_inv' => $nilaiBayar,
                'v_cy_conv' => 1.0,
                'v_inv_payrecpt' => $nilaiBayar,
                'v_idr' => $nilaiBayar,
                'c_cost_dbcr' => 'D',
                'v_inv_srce' => $nilaiBayar,

                'e_inv_precptitm' => $data['uraian_pembayaran']
                    ?? 'Pembayaran Gaji',
                'c_cost_cntl' => '-',
                'i_pay_check' => $data['no_giro_cek'] ?? null,
                'i_bank_note' => $data['nomor_bukti'] ?? null,
                'd_bank_note' => $data['tgl_proses'] ?? null,
            ]);
        }
    
        
        // 6. Update status TMEMPSALPAY.
        if (
            !empty($data['tgl_proses']) &&
            !empty($data['bank_kode'])
        ) {
            $updated = $this->tmempsalpayRepo->updateStatusBayar(
                $data['tgl_proses'],
                $data['bank_kode'],
                $orgPayrecpt,
                $noBuktiMedia,
                $tglBukti,
                $rincianGaji
            );

            if ($updated === 0) {
                throw new RuntimeException(
                    'Tidak ada data gaji yang diperbarui. Transaksi dibatalkan.'
                );
            }
        }

        return $header;
    });
}


    /**
     * Memperbarui transaksi pembayaran gaji yang sudah tersimpan (Update sesuai FD Point 34).
     */
    
    
    public function updatePembayaranGaji(
        string $iInvPayrecpt,
        array $data,
        string $username
    ): void {
        DB::transaction(function () use (
            $iInvPayrecpt,
            $data,
            $username
        ) {
            $cashout = $this->cashoutRepo->findByNoBukti($iInvPayrecpt);

            if (! $cashout) {
                throw new RuntimeException(
                    "Transaksi dengan nomor {$iInvPayrecpt} tidak ditemukan untuk diubah."
                );
            }

            // Update header TMCASHOUT.
            $this->cashoutRepo->update($iInvPayrecpt, [
                'e_inv_payrecpt' => $data['uraian_pembayaran']
                    ?? $cashout->e_inv_payrecpt,
                'c_busassc' => $data['pj_kode']
                    ?? $cashout->c_busassc,
                'i_entry' => $username,
                'd_entry' => now(),
            ]);

            logger()->info('UPDATE PEMBAYARAN GAJI - DATA REKENING', [
            'nomor_bukti' => $iInvPayrecpt,
            'rek_bayar_no' => $data['rek_bayar_no'] ?? null,
            'rek_bayar_bank_kode' => $data['rek_bayar_bank_kode'] ?? null,
            'rek_bayar_jenis_kode' => $data['rek_bayar_jenis_kode'] ?? null,
            ]);

            
            // Ambil detail transaksi lama sebelum di-update.
            $itemLama = $this->cashoutItemRepo
                ->findByNoBukti($iInvPayrecpt)
                ->first();

            if (! $itemLama) {
                throw new RuntimeException(
                    "Detail transaksi {$iInvPayrecpt} tidak ditemukan."
                );
            }

            // Update detail TMCASHOUTITEM.
            $this->cashoutItemRepo->updateByNoBukti($iInvPayrecpt, [
                'e_inv_precptitm' => $data['uraian_pembayaran']
                    ?? 'Pembayaran Gaji',
                'c_pay' => $data['cara_pembayaran'] ?? 'TRF',

                // Rekening dan bank sumber.
                'c_bank' => $data['rek_bayar_bank_kode']
                    ?? $itemLama->c_bank,
                'i_bank_acct' => $data['rek_bayar_no']
                    ?? $itemLama->i_bank_acct,
                'c_bank_accttype' => $data['rek_bayar_jenis_kode']
                    ?? $itemLama->c_bank_accttype,
                'i_pay_check' => $data['no_giro_cek']
                    ?? $itemLama->i_pay_check,

                // Pertahankan nilai PON lama jika input kosong.
                'c_pgm' => filled($data['pon_no'] ?? null)
                    ? $data['pon_no']
                    : $itemLama->c_pgm,
                'c_pgm_sub' => filled($data['pon_sub'] ?? null)
                    ? $data['pon_sub']
                    : $itemLama->c_pgm_sub,
                'c_pgm_ver' => filled($data['pon_seq'] ?? null)
                    ? $data['pon_seq']
                    : $itemLama->c_pgm_ver,
            ]);

        });
    }



    /**
     * Menghapus transaksi pembayaran gaji dan mengembalikan status TMEMPSALPAY.
     */
    public function deletePembayaranGaji(string $iInvPayrecpt): void
    {
        DB::transaction(function () use ($iInvPayrecpt) {
            // 1. Rollback TMEMPSALPAY
            $this->tmempsalpayRepo->rollbackStatusBayar($iInvPayrecpt);

            // 2. Delete Detail
            $this->cashoutItemRepo->deleteByNoBukti($iInvPayrecpt);

            // 3. Delete Header
            $this->cashoutRepo->delete($iInvPayrecpt);
        });
    }

    public function getBankGajiByReferensi(
        string $tglProsesGaji,
        string $referensiGaji,
        string $noBuktiMedia
    ): ?string {
        return $this->tmempsalpayRepo->getBankGajiByReferensi(
            $tglProsesGaji,
            $referensiGaji,
            $noBuktiMedia
        );
    }
}
