<?php

namespace App\Repositories;

use App\Models\Tmempsalpay;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TmempSalPayRepository
{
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
                $q->where('c.n_bank', 'like', "%{$namaBank}%")
                    ->orWhere('a.c_bank_gaji', 'like', "%{$namaBank}%");
            });
        }

        return $query->groupBy('a.d_proc_gaji', 'a.c_bank_gaji', 'c.n_bank')
            ->orderByDesc('a.d_proc_gaji')
            ->orderBy('a.c_bank_gaji')
            ->get();
    }

    /**
     * Mengambil rincian gaji per unit organisasi untuk satu periode dan bank.
     * Sesuai Query 10 FD.
     */
    public function getRincianGaji(string $tglProsesGaji, string $bankGaji): Collection
    {
        return Tmempsalpay::query()
            ->from('tmempsalpay as a')
            ->leftJoin('trorg as b', 'a.c_org_cur', '=', 'b.c_org_cur')
            ->selectRaw('a.c_org_cur as unit_org')
            ->selectRaw('COALESCE(b.n_org, a.c_org_cur) as nama_unit')
            ->selectRaw('a.c_bank_gaji as via')
            ->selectRaw('SUM(a.v_emp_tunjgaji) as besar_gaji')
            ->selectRaw('SUM(a.v_emp_potgaji) as potongan')
            ->selectRaw('SUM(COALESCE(a.v_emp_gaji, a.v_emp_tunjgaji - a.v_emp_potgaji)) as jumlah_dibayar')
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
    ): int {
        return Tmempsalpay::query()
            ->whereDate('d_proc_gaji', $tglProses)
            ->where('c_bank_gaji', 'like', $bankKode.'%')
            ->update([
                'c_sal_paystat' => 'TRN',
                'c_org_payrecpt' => $orgPayrecpt,
                'i_inv_payrecpt' => $noBuktiMedia,
                'd_inv_payrecpt' => $tglBukti,
            ]);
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

    public function findRekapCostCenter(
        string $tanggalProsesGaji,
        ?string $bankKas = null,
        ?string $lokasi = null,
        ?string $nomorBukti = null,
    ): Collection {
        return Tmempsalpay::query()
            ->from('tmempsalpay as a')
            ->leftJoin(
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
                "CONCAT(a.c_org_cur, ' - ', COALESCE(b.n_org, a.c_org_cur)) AS cost_center"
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
            ->groupBy(
                'a.c_org_cur',
                'b.n_org',
                'a.c_emp_payloc',
                'a.c_cost'
            )
            ->orderByRaw('1, 2, 4')
            ->get();
    }

    public function existsForFilter(
        string $tanggalProsesGaji,
        ?string $bankKas = null,
        ?string $lokasi = null,
        ?string $nomorBukti = null,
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
            ->exists();
    }

    public function insertFromVempSalPay(
        string $periodeGaji,
        string $nomorBuktiGaji,
        string $bankGaji,
        string $lokasiBayar,
        string $iUser,
    ): int {
        $sql = <<<'SQL'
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
                'IDR',
                SUM(v_emp_tunjgaji),
                SUM(v_emp_potgaji),
                SUM(v_emp_tunjgaji) - SUM(v_emp_potgaji),
                'CO',
                '-',
                '-',
                '-',
                NULL,
                ?,
                CURRENT_TIMESTAMP,
                '-',
                '-',
                '-'
            FROM vempsalpay
            WHERE d_proc_gaji = ?
              AND i_jour LIKE ?
              AND c_bank_gaji LIKE ?
              AND c_emp_payloc LIKE ?
            GROUP BY
                d_proc_gaji,
                c_bank_gaji,
                c_emp_payloc,
                c_org_cur,
                c_cost,
                i_jour
            SQL;

        return DB::affectingStatement($sql, [
            $iUser,
            $periodeGaji,
            $nomorBuktiGaji,
            $bankGaji,
            $lokasiBayar,
        ]);
    }

    /**
     * INSERT fallback tingkat-3 dari VEMPSALPAYEMP.
     *
     * Dipakai ketika filter tidak mempunyai baris VEMPSALPAY.
     * c_cost disalin apa adanya dari sumber (aturan seragam
     * per sumber, disepakati setelah verifikasi data:
     * tiap kombinasi org-bank tepat satu cost).
     */
    public function insertFromVempSalPayEmp(
        string $periodeGaji,
        string $nomorBuktiGaji,
        string $bankGaji,
        string $lokasiBayar,
        string $iUser,
    ): int {
        $sql = <<<'SQL'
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
                'IDR',
                SUM(v_emp_tunjgaji),
                SUM(v_emp_potgaji),
                SUM(v_emp_tunjgaji) - SUM(v_emp_potgaji),
                'CO',
                '-',
                '-',
                '-',
                NULL,
                ?,
                CURRENT_TIMESTAMP,
                '-',
                '-',
                '-'
            FROM vempsalpayemp
            WHERE d_proc_gaji = ?
              AND i_jour LIKE ?
              AND c_bank_gaji LIKE ?
              AND c_emp_payloc LIKE ?
            GROUP BY
                d_proc_gaji,
                c_bank_gaji,
                c_emp_payloc,
                c_org_cur,
                c_cost,
                i_jour
            SQL;

        return DB::affectingStatement($sql, [
            $iUser,
            $periodeGaji,
            $nomorBuktiGaji,
            $bankGaji,
            $lokasiBayar,
        ]);
    }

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
               AND (c_org_id = ? OR c_org_id IS NULL)
               AND c_bank_gaji LIKE ?
               AND c_emp_payloc LIKE ?',
            [
                $periodeGaji,
                $nomorBuktiGaji,
                'CO',
                $bankGaji,
                $lokasiBayar,
            ]
        );
    }
}
