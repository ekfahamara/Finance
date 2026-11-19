<?php

namespace App\Repositories;

use App\Models\VempSalPay;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class VempSalPayRepository
{
    /**
     * Dropdown No. Bukti Gaji.
     * Sumber: VEMPSALPAY.
     *
     * @return array<int, string>
     */
    public function findDistinctNoBukti(
        string $tanggalProsesGaji
    ): array {
        return VempSalPay::query()
            ->whereDate('d_proc_gaji', $tanggalProsesGaji)
            ->whereNotNull('i_jour')
            ->where('i_jour', '<>', '')
            ->distinct()
            ->orderBy('i_jour')
            ->pluck('i_jour')
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Dropdown Bank/Kas.
     * Sumber: VEMPSALPAY.
     *
     * @return array<int, string>
     */
    public function findDistinctBankGaji(
        string $tanggalProsesGaji
    ): array {
        return VempSalPay::query()
            ->whereDate('d_proc_gaji', $tanggalProsesGaji)
            ->whereNotNull('c_bank_gaji')
            ->where('c_bank_gaji', '<>', '')
            ->distinct()
            ->orderBy('c_bank_gaji')
            ->pluck('c_bank_gaji')
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Dropdown Lokasi.
     * WAJIB c_emp_payloc.
     *
     * @return array<int, string>
     */
    public function findDistinctLokasi(
        string $tanggalProsesGaji
    ): array {
        return VempSalPay::query()
            ->whereDate('d_proc_gaji', $tanggalProsesGaji)
            ->whereNotNull('c_emp_payloc')
            ->where('c_emp_payloc', '<>', '')
            ->distinct()
            ->orderBy('c_emp_payloc')
            ->pluck('c_emp_payloc')
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->values()
            ->all();
    }

    public function countByPeriodeAndCost(
        string $tanggalProsesGaji,
        string $coa,
    ): int {
        return VempSalPay::query()
            ->whereDate('d_proc_gaji', $tanggalProsesGaji)
            ->where('c_cost', $coa)
            ->count();
    }

    /**
     * Popup Daftar Bukti Gaji (FD No. 4,5,6).
     *
     * FD (prefix DBFISP0. dilepas, pakai tabel polos):
     * SELECT DISTINCT i_jour AS NOMOR_BUKTI_GAJI, c_bank_gaji AS DIBAYAR_VIA,
     *        c_emp_payloc AS LOKASI
     * FROM vempsalpay
     * WHERE TO_CHAR(d_proc_gaji, 'yyyy-mm') = :periode
     *   AND SUBSTR(c_org_cur, 1, 2) IN (:organisasi)
     * GROUP BY i_jour, c_bank_gaji, c_emp_payloc
     * ORDER BY 1, 2, 3
     *
     * Filter bank/lokasi bersifat opsional (penyempitan client-side).
     *
     * @param  array<int, string>|null  $orgEselon
     */
    public function findByPeriode(
        string $periode,
        ?array $orgEselon = null,
        ?string $bankKas = null,
        ?string $lokasi = null,
    ): Collection {
        return VempSalPay::query()
            ->selectRaw(
                'DISTINCT
                    i_jour AS nomor_bukti_gaji,
                    c_bank_gaji AS dibayar_via,
                    c_emp_payloc AS lokasi'
            )
            ->where('d_proc_gaji', 'like', "{$periode}%")
            ->when(
                ! empty($orgEselon),
                fn ($query) => $query->whereIn(
                    DB::raw('SUBSTR(c_org_cur, 1, 2)'),
                    $orgEselon
                )
            )
            ->when(
                filled($bankKas),
                fn ($query) => $query->where(
                    'c_bank_gaji',
                    $bankKas
                )
            )
            ->when(
                filled($lokasi),
                fn ($query) => $query->where(
                    'c_emp_payloc',
                    $lokasi
                )
            )
            ->groupBy(
                'i_jour',
                'c_bank_gaji',
                'c_emp_payloc'
            )
            ->orderBy('i_jour')
            ->orderBy('c_bank_gaji')
            ->orderBy('c_emp_payloc')
            ->get();
    }

    /**
     * Preview Rekap Cost Center dari VEMPSALPAY (FD: jika data belum ada
     * di TMEMPSALPAY).
     *
     * FD (prefix DBFISP0. dilepas, pakai tabel polos):
     * SELECT a.c_org_echl, a.c_org_cur, b.n_org, a.c_emp_payloc,
     *        SUM(a.v_emp_tunjgaji), SUM(a.v_emp_potgaji),
     *        SUM(a.v_emp_tunjgaji) - SUM(a.v_emp_potgaji), a.c_cost AS coa
     * FROM vempsalpay a, trorg b
     * WHERE a.d_proc_gaji = :periode_gaji
     *   AND a.c_org_cur = b.c_org_cur
     * GROUP BY a.c_org_echl, a.c_org_cur, b.n_org, a.c_emp_payloc, a.c_cost
     * ORDER BY 1, 2, 4
     *
     * Filter nomor/bank/lokasi tetap aktif (di FD di-comment) karena
     * Show mewajibkan ketiganya; JOIN dibuat inner sesuai FD.
     *
     * $grupkanBank menambah a.c_bank_gaji ke SELECT sekaligus GROUP BY supaya
     * nominal per bank tidak tercampur. $grupkanKode melakukan hal yang sama
     * untuk a.c_cost agar rekap cetak bisa dipecah per kode. Dipakai jalur
     * print saja; layar tetap memakai GROUP BY FD apa adanya. Kolom baru
     * disisipkan setelah kolom ke-4 karena ORDER BY 1, 2, 4 mengacu nomor
     * urut select.
     */
    public function findRekapCostCenter(
        string $tanggalProsesGaji,
        ?string $nomorGaji = null,
        ?string $bankGaji = null,
        ?string $lokasiBayar = null,
        bool $grupkanBank = false,
        bool $grupkanKode = false,
    ): Collection {
        return VempSalPay::query()
            ->from('vempsalpay as a')
            ->join(
                'trorg as b',
                'a.c_org_cur',
                '=',
                'b.c_org_cur'
            )
            ->selectRaw(
                'a.c_org_echl AS org_echl'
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
            ->selectRaw(
                'a.c_cost AS coa'
            )
            ->whereDate(
                'a.d_proc_gaji',
                $tanggalProsesGaji
            )
            ->when(
                filled($nomorGaji),
                fn ($query) => $query->where(
                    'a.i_jour',
                    'like',
                    $nomorGaji
                )
            )
            ->when(
                filled($bankGaji),
                fn ($query) => $query->where(
                    'a.c_bank_gaji',
                    'like',
                    $bankGaji
                )
            )
            ->when(
                filled($lokasiBayar),
                fn ($query) => $query->where(
                    'a.c_emp_payloc',
                    'like',
                    $lokasiBayar
                )
            )
            ->groupBy([
                'a.c_org_echl',
                'a.c_org_cur',
                'b.n_org',
                'a.c_emp_payloc',
                'a.c_cost',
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
     * Daftar kode COA (c_cost) unik untuk judul Rekapitulasi.
     * Kolom nomor bukti di VEMPSALPAY adalah i_jour.
     *
     * @return array<int, string>
     */
    public function findDistinctCostCodes(
        string $tanggalProsesGaji,
        ?string $nomorBukti = null,
        ?string $bankKas = null,
        ?string $lokasi = null,
    ): array {
        return VempSalPay::query()
            ->select('c_cost')
            ->whereDate('d_proc_gaji', $tanggalProsesGaji)
            ->when(
                filled($nomorBukti),
                fn ($query) => $query->where('i_jour', 'like', $nomorBukti)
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
