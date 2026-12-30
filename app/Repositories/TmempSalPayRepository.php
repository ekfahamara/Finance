<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Tmempsalpay;
use App\Models\Trorg;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TmempSalPayRepository
{
    private const ORG_ID_DEFAULT = 'CO';

    private const CURRENCY_DEFAULT = 'IDR';

    private const STATUS_DEFAULT = '-';

    /**
     * Dropdown No. Bukti Gaji dari data collecting (i_inv_gaji).
     *
     * Melengkapi sumber VEMPSALPAY agar tanggal yang datanya sudah
     * di-collecting tetap bisa difilter walau sumber preview kosong.
     *
     * @return array<int, string>
     */
    public function findDistinctNoBukti(
        string $tanggalProsesGaji
    ): array {
        return Tmempsalpay::query()
            ->whereDate('d_proc_gaji', $tanggalProsesGaji)
            ->whereNotNull('i_inv_gaji')
            ->distinct()
            ->orderBy('i_inv_gaji')
            ->pluck('i_inv_gaji')
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Dropdown Bank/Kas dari data collecting (c_bank_gaji).
     *
     * @return array<int, string>
     */
    public function findDistinctBankGaji(
        string $tanggalProsesGaji
    ): array {
        return Tmempsalpay::query()
            ->whereDate('d_proc_gaji', $tanggalProsesGaji)
            ->whereNotNull('c_bank_gaji')
            ->distinct()
            ->orderBy('c_bank_gaji')
            ->pluck('c_bank_gaji')
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Dropdown Lokasi dari data collecting (c_emp_payloc).
     *
     * @return array<int, string>
     */
    public function findDistinctLokasi(
        string $tanggalProsesGaji
    ): array {
        return Tmempsalpay::query()
            ->whereDate('d_proc_gaji', $tanggalProsesGaji)
            ->whereNotNull('c_emp_payloc')
            ->distinct()
            ->orderBy('c_emp_payloc')
            ->pluck('c_emp_payloc')
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Mengambil daftar bukti gaji dari TMEMPSALPAY (fallback jika VEMPSALPAYLIST kosong).
     */
    public function getDaftarBuktiGajiFallback(
        ?string $tglDari = null,
        ?string $tglSampai = null,
        ?string $bank = null,
        ?string $namaBank = null,
    ): Collection {
        $query = Tmempsalpay::query()
            ->from('tmempsalpay as a')
            ->leftJoin('trbank as c', 'a.c_bank_gaji', '=', 'c.c_bank')
            ->selectRaw('a.d_proc_gaji as tgl_gaji')
            ->selectRaw('a.c_bank_gaji as bank_kode')
            ->selectRaw('COALESCE(c.n_bank, a.c_bank_gaji) as bank_nama')
            ->selectRaw('SUM(COALESCE(a.v_emp_gaji, a.v_emp_tunjgaji - a.v_emp_potgaji)) as jumlah')
            ->selectRaw('COUNT(*) as total_unit');

        if (filled($tglDari)) {
            $query->where('a.d_proc_gaji', '>=', $tglDari);
        }

        if (filled($tglSampai)) {
            $query->where('a.d_proc_gaji', '<=', $tglSampai);
        }

        if (filled($bank)) {
            $query->where('a.c_bank_gaji', $bank);
        }

        if (filled($namaBank)) {
            $query->where(function ($q) use ($namaBank) {
                $q->whereLike('c.n_bank', "%{$namaBank}%")
                    ->orWhereLike('a.c_bank_gaji', "%{$namaBank}%");
            });
        }

        return $query->groupBy('a.d_proc_gaji', 'a.c_bank_gaji', 'c.n_bank')
            ->orderByDesc('a.d_proc_gaji')
            ->orderBy('a.c_bank_gaji')
            ->get();
    }

    /**
     * Mengambil rincian gaji per unit organisasi untuk satu periode dan bank.
     * Nama organisasi diambil dari record TRORG dengan D_ENTRY terbaru.
     */
    public function getRincianGaji(string $tglProsesGaji, string $bankGaji): Collection
    {
        // Mengambil satu record organisasi terbaru untuk setiap C_ORG_CUR.
        $orgLookup = Trorg::query()
            ->selectRaw('c_org_cur, n_org, ROW_NUMBER() OVER (PARTITION BY c_org_cur ORDER BY d_entry DESC NULLS LAST, d_org_start DESC NULLS LAST, i_org DESC) AS rn');

        return Tmempsalpay::query()
            ->from('tmempsalpay as a')
            // ->leftJoin('trorg as b', 'a.c_org_cur', '=', 'b.c_org_cur')
            // Mengambil hanya satu nama organisasi berdasarkan D_ENTRY terbaru.
            ->leftJoinSub($orgLookup, 'b', function ($join) {
                $join->on('a.c_org_cur', '=', 'b.c_org_cur')->where('b.rn', '=', 1);
            })
            ->selectRaw('a.c_org_cur as unit_org')
            ->selectRaw('COALESCE(b.n_org, a.c_org_cur) as nama_unit')
            ->selectRaw('a.c_bank_gaji as via')
            ->selectRaw('SUM(a.v_emp_tunjgaji) as besar_gaji')
            ->selectRaw('SUM(a.v_emp_potgaji) as potongan')
            ->selectRaw('SUM(a.v_emp_tunjgaji - a.v_emp_potgaji) as jumlah_dibayar')
            ->selectRaw('a.i_inv_gaji')
            ->selectRaw('a.c_cost')
            ->selectRaw('a.c_emp_payloc')
            ->whereDate('a.d_proc_gaji', $tglProsesGaji)
            ->where('a.c_bank_gaji', 'like', $bankGaji.'%')
            ->groupBy('a.c_org_cur', 'b.n_org', 'a.c_bank_gaji', 'a.i_inv_gaji', 'a.c_cost', 'a.c_emp_payloc')
            ->orderBy('a.c_org_cur')
            ->orderBy('a.c_bank_gaji')
            ->get();
    }

    /**
     * Update status pembayaran di TMEMPSALPAY setelah transaksi kas keluar dibuat.
     */
    public function updateStatusBayar(
        string $tglProses,
        string $bankKode,
        string $orgPayrecpt,
        string $noBuktiMedia,
        string $tglBukti,
        array $rincianGaji
    ): int {
        $totalUpdated = 0;
        $totalExpected = 0;

        foreach ($rincianGaji as $item) {
            if (
                empty($item['unit_org']) ||
                empty($item['i_inv_gaji']) ||
                ! array_key_exists('c_cost', $item) ||
                ! array_key_exists('c_emp_payloc', $item)
            ) {
                throw new \RuntimeException(
                    'Identitas rincian gaji tidak lengkap. Transaksi dibatalkan.'
                );
            }

            $query = Tmempsalpay::query()
                ->whereDate('d_proc_gaji', $tglProses)
                ->where('c_bank_gaji', $bankKode)
                ->where('c_org_cur', $item['unit_org'])
                ->where('i_inv_gaji', $item['i_inv_gaji']);

            if ($item['c_cost'] === null) {
                $query->whereNull('c_cost');
            } else {
                $query->where('c_cost', $item['c_cost']);
            }

            if ($item['c_emp_payloc'] === null) {
                $query->whereNull('c_emp_payloc');
            } else {
                $query->where('c_emp_payloc', $item['c_emp_payloc']);
            }

            // Hanya gaji yang belum ditautkan ke bukti pembayaran.
            $query->where('c_sal_paystat', '-')
                ->where('c_org_payrecpt', '-')
                ->where('i_inv_payrecpt', '-');

            $expected = (clone $query)->count();
            $updated = $query->update([
                'c_sal_paystat' => 'TRN',
                'c_org_payrecpt' => $orgPayrecpt,
                'i_inv_payrecpt' => $noBuktiMedia,
                'd_inv_payrecpt' => $tglBukti,
            ]);

            if ($updated !== $expected) {
                throw new \RuntimeException(
                    "Jumlah baris gaji yang diperbarui tidak sesuai untuk unit {$item['unit_org']}."
                );
            }

            $totalExpected += $expected;
            $totalUpdated += $updated;
        }

        if ($totalExpected === 0 || $totalUpdated !== $totalExpected) {
            throw new \RuntimeException(
                'Tidak ada data gaji yang diperbarui secara konsisten. Transaksi dibatalkan.'
            );
        }

        return $totalUpdated;
    }

    /**
     * Rollback status pembayaran di TMEMPSALPAY ketika transaksi kas keluar dihapus.
     */
    public function rollbackStatusBayar(string $iInvPayrecpt): int
    {
        return Tmempsalpay::query()
            ->where('i_inv_payrecpt', $iInvPayrecpt)
            ->update([
                'c_sal_paystat' => '-',
                'c_org_payrecpt' => '-',
                'i_inv_payrecpt' => '-',
                'd_inv_payrecpt' => null,
            ]);
    }

    /**
     * Rekap Cost Center dari TMEMPSALPAY (FD tabel Rekap Cost Center).
     *
     * FD (tabel polos tanpa prefix DBFISP0.):
     * SELECT SUBSTR(a.c_org_cur, 1, 2) AS c_org_echl,
     *        a.c_org_cur AS Kode_unit_organisasi, b.n_org AS Nama_unit_organisasi,
     *        a.c_emp_payloc,
     *        SUM(a.v_emp_tunjgaji) AS Besar_Gaji, SUM(a.v_emp_potgaji) AS Pihak_Lain,
     *        SUM(a.v_emp_tunjgaji) - SUM(a.v_emp_potgaji) AS Yang_Bersangkutan
     * FROM tmempsalpay a, trorg b
     * WHERE a.d_proc_gaji = :tanggal_proses AND a.c_bank_gaji LIKE :bank
     *   AND a.c_emp_payloc LIKE :lokasi
     *   AND SUBSTR(a.c_org_cur, 1, 2) IN (:daftar_eselon)
     *   AND a.i_inv_gaji LIKE :nomor_bukti AND a.c_org_cur = b.c_org_cur
     * GROUP BY a.c_org_cur, b.n_org, a.c_emp_payloc
     * ORDER BY 1, 2, 4
     *
     * Kolom cost_center/org_cur adalah alias bantu untuk Blade (tidak ada di FD).
     *
     * $grupkanBank menambah a.c_bank_gaji ke SELECT sekaligus GROUP BY supaya
     * nominal per bank tidak tercampur. $grupkanKode melakukan hal yang sama
     * untuk a.c_cost agar rekap cetak bisa dipecah per kode. Dipakai jalur
     * print saja; layar tetap memakai GROUP BY FD apa adanya. Kolom baru
     * disisipkan setelah kolom ke-4 karena ORDER BY 1, 2, 4 mengacu nomor
     * urut select.
     *
     * @param  array<int, string>|null  $daftarEselon
     */
    public function findRekapCostCenter(
        string $tanggalProsesGaji,
        ?string $bankKas = null,
        ?string $lokasi = null,
        ?string $nomorBukti = null,
        ?array $daftarEselon = null,
        bool $grupkanBank = false,
        bool $grupkanKode = false,
    ): Collection {
        return Tmempsalpay::query()
            ->from('tmempsalpay as a')
            ->join(
                'trorg as b',
                'a.c_org_cur',
                '=',
                'b.c_org_cur'
            )
            ->selectRaw(
                'SUBSTR(a.c_org_cur, 1, 2) AS org_echl'
            )
            ->selectRaw(
                'a.c_org_cur AS org_cur'
            )
            ->selectRaw(
                'a.c_org_cur AS kode_unit_organisasi'
            )
            ->selectRaw(
                'COALESCE(b.n_org, a.c_org_cur) AS nama_unit_organisasi'
            )
            ->selectRaw(
                "CONCAT(CONCAT(a.c_org_cur, ' - '), COALESCE(b.n_org, a.c_org_cur)) AS cost_center"
            )
            ->selectRaw(
                'a.c_emp_payloc AS lokasi'
            )
            ->selectRaw(
                'SUM(a.v_emp_tunjgaji) AS besar_gaji'
            )
            ->selectRaw(
                'SUM(a.v_emp_potgaji) AS pihak_lain'
            )
            ->when(
                $grupkanBank,
                fn ($query) => $query->selectRaw(
                    'a.c_bank_gaji AS bank_gaji'
                )
            )
            ->when(
                $grupkanKode,
                fn ($query) => $query->selectRaw(
                    'a.c_cost AS c_cost'
                )
            )
            ->selectRaw(
                'SUM(a.v_emp_tunjgaji) - SUM(a.v_emp_potgaji) AS yang_bersangkutan'
            )
            ->where(
                'a.d_proc_gaji',
                $tanggalProsesGaji
            )
            ->where(
                'a.c_bank_gaji',
                'like',
                filled($bankKas) ? $bankKas : '%'
            )
            ->where(
                'a.c_emp_payloc',
                'like',
                filled($lokasi) ? $lokasi : '%'
            )
            ->where(
                'a.i_inv_gaji',
                'like',
                filled($nomorBukti) ? $nomorBukti : '%'
            )
            ->when(
                ! empty($daftarEselon),
                fn ($query) => $query->whereIn(
                    DB::raw('SUBSTR(a.c_org_cur, 1, 2)'),
                    $daftarEselon
                )
            )
            ->groupBy([
                'a.c_org_cur',
                'b.n_org',
                'a.c_emp_payloc',
            ])
            ->when(
                $grupkanBank,
                fn ($query) => $query->groupBy('a.c_bank_gaji')
            )
            ->when(
                $grupkanKode,
                fn ($query) => $query->groupBy('a.c_cost')
            )
            ->orderByRaw('1, 2, 4')
            ->get();
    }

    /**
     * @param  array<int, string>|null  $daftarEselon
     */
    public function existsForFilter(
        string $tanggalProsesGaji,
        ?string $bankKas = null,
        ?string $lokasi = null,
        ?string $nomorBukti = null,
        ?array $daftarEselon = null,
    ): bool {
        return Tmempsalpay::query()
            ->from('tmempsalpay as a')
            ->where(
                'a.d_proc_gaji',
                $tanggalProsesGaji
            )
            ->where(
                'a.c_bank_gaji',
                'like',
                filled($bankKas) ? $bankKas : '%'
            )
            ->where(
                'a.c_emp_payloc',
                'like',
                filled($lokasi) ? $lokasi : '%'
            )
            ->where(
                'a.i_inv_gaji',
                'like',
                filled($nomorBukti) ? $nomorBukti : '%'
            )
            ->when(
                ! empty($daftarEselon),
                fn ($query) => $query->whereIn(
                    DB::raw('SUBSTR(a.c_org_cur, 1, 2)'),
                    $daftarEselon
                )
            )
            ->exists();
    }

    public function existsForPeriodAndCoa(
        string $tanggalProsesGaji,
        string $coa,
    ): bool {
        return Tmempsalpay::query()
            ->where('d_proc_gaji', $tanggalProsesGaji)
            ->where('c_cost', $coa)
            ->exists();
    }

    /**
     * INSERT TMEMPSALPAY dari VEMPSALPAY (FD: isi TMEMPSALPAY dari VEMPSALPAY).
     *
     * Tabel sumber polos tanpa prefix DBFISP0.. Agregasi mengikuti
     * granularitas FD (d_proc_gaji, c_bank_gaji, c_emp_payloc, c_org_cur,
     * c_cost, i_jour -> i_inv_gaji) dengan SUM(tunj)/SUM(pot)/selisihnya.
     */
    private function buildInsertSql(): string
    {
        $orgId = self::ORG_ID_DEFAULT;
        $currency = self::CURRENCY_DEFAULT;
        $status = self::STATUS_DEFAULT;
        // Lewat grammar supaya di Oracle menjadi "DBFISP0"."VEMPSALPAY".
        $source = DB::connection()->getQueryGrammar()->wrapTable('vempsalpay');

        return <<<"SQL"
            INSERT INTO tmempsalpay (
                d_proc_gaji,
                c_bank_gaji,
                c_emp_payloc,
                c_org_cur,
                c_cost,
                i_inv_gaji,
                c_cy,
                v_emp_tunjgaji,
                v_emp_potgaji,
                v_emp_gaji,
                c_org_id,
                c_sal_paystat,
                c_org_payrecpt,
                i_inv_payrecpt,
                d_inv_payrecpt,
                i_entry,
                d_entry,
                c_pot_paystat,
                c_org_payrecpt1,
                i_inv_payrecpt1
            )
            SELECT
                d_proc_gaji,
                c_bank_gaji,
                c_emp_payloc,
                c_org_cur,
                c_cost,
                i_jour,
                '{$currency}',
                SUM(v_emp_tunjgaji),
                SUM(v_emp_potgaji),
                SUM(v_emp_tunjgaji) - SUM(v_emp_potgaji),
                '{$orgId}',
                '{$status}',
                '{$status}',
                '{$status}',
                NULL,
                ?,
                CURRENT_TIMESTAMP,
                '{$status}',
                '{$status}',
                '{$status}'
            FROM {$source}
            WHERE d_proc_gaji = ?
              AND c_cost = ?
            GROUP BY
                d_proc_gaji,
                c_bank_gaji,
                c_emp_payloc,
                c_org_cur,
                c_cost,
                i_jour
            SQL;
    }

    public function insertFromVempSalPay(
        string $periodeGaji,
        string $coa,
        string $iUser,
    ): int {
        return DB::affectingStatement($this->buildInsertSql(), [
            $iUser,
            $periodeGaji,
            $coa,
        ]);
    }

    /**
     * DELETE sesuai spec FD (strict: c_org_id = :organisasi_pemroses,
     * tanpa toleransi NULL).
     */
    public function deleteByFilter(
        string $periodeGaji,
        string $nomorBuktiGaji,
        string $bankGaji,
        string $lokasiBayar,
    ): int {
        return DB::delete(
            'DELETE FROM tmempsalpay
             WHERE d_proc_gaji = ?
               AND i_inv_gaji LIKE ?
               AND c_org_id = ?
               AND c_bank_gaji LIKE ?
               AND c_emp_payloc LIKE ?',
            [
                $periodeGaji,
                $nomorBuktiGaji,
                self::ORG_ID_DEFAULT,
                $bankGaji,
                $lokasiBayar,
            ]
        );
    }

    public function getBankGajiByReferensi(
        string $tglProsesGaji,
        string $referensiGaji,
        string $noBuktiMedia
    ): ?string {
        $banks = Tmempsalpay::query()
            ->whereDate('d_proc_gaji', $tglProsesGaji)
            ->where('i_inv_gaji', $referensiGaji)
            ->where('i_inv_payrecpt', $noBuktiMedia)
            ->distinct()
            ->pluck('c_bank_gaji')
            ->filter()
            ->values();

        if ($banks->count() !== 1) {
            logger()->warning('Bank gaji tidak ditemukan atau ambigu saat memuat transaksi', [
                'tanggal_proses' => $tglProsesGaji,
                'referensi_gaji' => $referensiGaji,
                'no_bukti_media' => $noBuktiMedia,
                'daftar_bank' => $banks->all(),
            ]);

            return null;
        }

        return (string) $banks->first();
    }

    /**
     * Daftar kode COA (c_cost) unik untuk judul Rekapitulasi.
     * Kolom nomor bukti di TMEMPSALPAY adalah i_inv_gaji.
     *
     * @return array<int, string>
     */
    public function findDistinctCostCodes(
        string $tanggalProsesGaji,
        ?string $nomorBukti = null,
        ?string $bankKas = null,
        ?string $lokasi = null,
    ): array {
        return Tmempsalpay::query()
            ->select('c_cost')
            ->whereDate('d_proc_gaji', $tanggalProsesGaji)
            ->when(
                filled($nomorBukti),
                fn ($query) => $query->where('i_inv_gaji', 'like', $nomorBukti)
            )
            ->when(
                filled($bankKas),
                fn ($query) => $query->where('c_bank_gaji', 'like', $bankKas)
            )
            ->when(
                filled($lokasi),
                fn ($query) => $query->where('c_emp_payloc', 'like', $lokasi)
            )
            ->distinct()
            ->pluck('c_cost')
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
