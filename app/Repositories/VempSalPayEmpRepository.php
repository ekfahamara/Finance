<?php

namespace App\Repositories;

use App\Models\VempSalPayEmp;
use Illuminate\Support\Collection;

class VempSalPayEmpRepository
{
    /**
     * Rincian karyawan per cost center (FD: tombol Ri).
     *
     * FD (tabel polos tanpa prefix DBFISP0., format TO_CHAR
     * dikerjakan di Blade bukan SQL):
     * SELECT ... FROM vempsalpayemp a JOIN tprrmempii b ON a.i_emp = b.i_emp
     * WHERE a.d_proc_gaji = :tanggal_proses AND a.i_jour LIKE :nomor_bukti
     *   AND a.c_org_cur = :unit_organisasi AND a.c_bank_gaji LIKE :bank_gaji
     *   AND a.c_emp_payloc LIKE :lokasi
     * UNION ALL
     * SELECT ... '-' AS n_emp FROM vempsalpayemp a
     * WHERE ... AND NOT EXISTS (SELECT 1 FROM tprrmempii b WHERE b.i_emp = a.i_emp)
     */
    public function findByCostCenter(
        string $tanggalProsesGaji,
        string $orgCur,
        ?string $bankKas = null,
        ?string $lokasi = null,
        ?string $nomorBukti = null,
        ?string $cCost = null,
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
            ->selectRaw('a.c_org_cur AS unit_org')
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
            ->whereDate(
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
            ->when(
                filled($cCost),
                fn ($query) => $query->where('a.c_cost', $cCost)
            )
            ->groupBy(
                'a.i_emp',
                'b.n_emp',
                'a.c_org_cur',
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
            ->whereDate(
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
            ->when(
                filled($cCost),
                fn ($query) => $query->where('a.c_cost', $cCost)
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

    public function findNetGajiByPeriodeAndCost(
        string $tanggalProsesGaji,
        string $coa,
    ): Collection {
        return VempSalPayEmp::query()
            ->select('i_emp')
            ->selectRaw('MAX(c_org_cur) AS c_org_cur')
            ->selectRaw(
                'SUM(v_emp_tunjgaji) - SUM(v_emp_potgaji) AS v_emp_netgaji'
            )
            ->whereDate('d_proc_gaji', $tanggalProsesGaji)
            ->where('c_cost', $coa)
            ->groupBy('i_emp')
            ->orderBy('i_emp')
            ->get();
    }
}
