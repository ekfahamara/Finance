<?php

namespace App\Repositories;

use App\Models\VempSalPayEmp;
use Illuminate\Support\Collection;

class VempSalPayEmpRepository
{
    public function findByCostCenter(
        string $tanggalProsesGaji,
        string $orgCur,
        ?string $bankKas = null,
        ?string $lokasi = null,
        ?string $nomorBukti = null,
    ): Collection {
        $bank = filled($bankKas)
            ? $bankKas
            : '%';

        $lok = filled($lokasi)
            ? $lokasi
            : '%';

        $jour = filled($nomorBukti)
            ? $nomorBukti
            : '%';

        $withNama = VempSalPayEmp::query()
            ->from('vempsalpayemp as a')
            ->join(
                'tprrmempii as b',
                'a.i_emp',
                '=',
                'b.i_emp'
            )
            ->selectRaw('a.i_emp AS nik')
            ->selectRaw('b.n_emp AS nama')
            ->selectRaw('a.c_org_asal AS unit_org')
            ->selectRaw('a.c_bank_gaji AS via')
            ->selectRaw('a.c_emp_payloc AS lokasi')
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
                'a.i_jour',
                'like',
                $jour
            )
            ->where(
                'a.c_org_cur',
                $orgCur
            )
            ->where(
                'a.c_bank_gaji',
                'like',
                $bank
            )
            ->where(
                'a.c_emp_payloc',
                'like',
                $lok
            )
            ->groupBy(
                'a.i_emp',
                'b.n_emp',
                'a.c_org_asal',
                'a.c_bank_gaji',
                'a.c_emp_payloc'
            );

        $withoutNama = VempSalPayEmp::query()
            ->from('vempsalpayemp as a')
            ->selectRaw('a.i_emp AS nik')
            ->selectRaw("'-' AS nama")
            ->selectRaw('a.c_org_asal AS unit_org')
            ->selectRaw('a.c_bank_gaji AS via')
            ->selectRaw('a.c_emp_payloc AS lokasi')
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
                'a.i_jour',
                'like',
                $jour
            )
            ->where(
                'a.c_org_cur',
                $orgCur
            )
            ->where(
                'a.c_bank_gaji',
                'like',
                $bank
            )
            ->where(
                'a.c_emp_payloc',
                'like',
                $lok
            )
            ->whereNotExists(
                function ($query) {
                    $query->selectRaw('1')
                        ->from('tprrmempii as b')
                        ->whereColumn(
                            'b.i_emp',
                            'a.i_emp'
                        );
                }
            )
            ->groupBy(
                'a.i_emp',
                'a.c_org_asal',
                'a.c_bank_gaji',
                'a.c_emp_payloc'
            );

        return $withNama
            ->unionAll($withoutNama)
            ->orderBy('nik')
            ->get();
    }

    /**
     * Dropdown No. Bukti fallback tingkat-3.
     *
     * Dipakai ketika tanggal tidak mempunyai baris VEMPSALPAY.
     *
     * @return array<int, string>
     */
    public function findDistinctNoBukti(string $tanggalProsesGaji): array
    {
        return VempSalPayEmp::query()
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
     * Dropdown Bank/Kas fallback tingkat-3.
     *
     * @return array<int, string>
     */
    public function findDistinctBankGaji(string $tanggalProsesGaji): array
    {
        return VempSalPayEmp::query()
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
     * Dropdown Lokasi fallback tingkat-3.
     *
     * @return array<int, string>
     */
    public function findDistinctLokasi(string $tanggalProsesGaji): array
    {
        return VempSalPayEmp::query()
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

    /**
     * Modal Daftar Bukti fallback tingkat-3.
     *
     * Alias kolom disamakan dengan versi VEMPSALPAY
     * (nomor_bukti_gaji, dibayar_via, lokasi) karena Page
     * memetakan berdasar nama tersebut.
     */
    public function findDaftarBukti(
        string $periode,
        ?string $bankKas = null,
        ?string $lokasi = null,
    ): Collection {
        return VempSalPayEmp::query()
            ->selectRaw(
                'DISTINCT
                    i_jour AS nomor_bukti_gaji,
                    c_bank_gaji AS dibayar_via,
                    c_emp_payloc AS lokasi'
            )
            ->where('d_proc_gaji', 'like', "{$periode}%")
            ->when(
                filled($bankKas),
                fn ($query) => $query->where('c_bank_gaji', $bankKas)
            )
            ->when(
                filled($lokasi),
                fn ($query) => $query->where('c_emp_payloc', $lokasi)
            )
            ->groupBy('i_jour', 'c_bank_gaji', 'c_emp_payloc')
            ->orderBy('i_jour')
            ->orderBy('c_bank_gaji')
            ->orderBy('c_emp_payloc')
            ->get();
    }

    /**
     * Rekap Cost Center fallback tingkat-3 dari VEMPSALPAYEMP.
     *
     * Dipakai ketika filter tidak ada di TMEMPSALPAY maupun
     * VEMPSALPAY. Granularitas level org (tanpa c_cost) agar
     * konsisten dengan rekap TMEMPSALPAY.
     */
    public function findRekapFallback(
        string $tanggalProsesGaji,
        ?string $bankKas = null,
        ?string $lokasi = null,
        ?string $nomorBukti = null,
    ): Collection {
        return VempSalPayEmp::query()
            ->from('vempsalpayemp as a')
            ->leftJoin(
                'trorg as b',
                'a.c_org_cur',
                '=',
                'b.c_org_cur'
            )
            ->selectRaw('SUBSTR(a.c_org_cur, 1, 2) AS org_echl')
            ->selectRaw('a.c_org_cur AS org_cur')
            ->selectRaw('a.c_org_cur AS kode_unit_organisasi')
            ->selectRaw(
                'COALESCE(b.n_org, a.c_org_cur) AS nama_unit_organisasi'
            )
            ->selectRaw(
                "CONCAT(a.c_org_cur, ' - ', COALESCE(b.n_org, a.c_org_cur)) AS cost_center"
            )
            ->selectRaw('a.c_emp_payloc AS lokasi')
            ->selectRaw('SUM(a.v_emp_tunjgaji) AS besar_gaji')
            ->selectRaw('SUM(a.v_emp_potgaji) AS pihak_lain')
            ->selectRaw(
                'SUM(a.v_emp_tunjgaji) - SUM(a.v_emp_potgaji) AS yang_bersangkutan'
            )
            ->whereDate(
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
                'a.i_jour',
                'like',
                filled($nomorBukti) ? $nomorBukti : '%'
            )
            ->groupBy(
                'a.c_org_cur',
                'b.n_org',
                'a.c_emp_payloc'
            )
            ->orderByRaw('1, 2, 4')
            ->get();
    }
}
