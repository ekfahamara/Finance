<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Tmemppl;
use Illuminate\Support\Collection;

class TmempplRepository
{
    /**
     * Data potongan karyawan per tipe yang aktif pada tanggal proses.
     *
     * MySQL (bukan Oracle): tanpa prefix skema DBADMSI, tanpa TO_CHAR,
     * satu klausa WHERE digabung AND, pembanding memakai `=`.
     *
     * @return Collection<int, object>
     */
    public function findPotonganByType(
        string $cType,
        string $tanggalProsesGaji
    ): Collection {
        return Tmemppl::query()
            ->from('tmemppl as a')
            ->join('tprrmempii as b', 'b.i_emp', '=', 'a.i_emp')
            ->where('a.c_type', $cType)
            ->whereDate('a.d_start', '<=', $tanggalProsesGaji)
            ->whereDate('a.d_finish', '>=', $tanggalProsesGaji)
            ->orderBy('a.i_emp')
            ->selectRaw('
                a.i_emp as nik,
                b.n_emp as nama,
                a.c_org_cur as org,
                a.n_emp_pl as nama_penerima,
                a.i_acct_pl as no_rekening,
                a.n_bank_pl as bank,
                a.v_emp_prdpay as nilai_potongan
            ')
            ->get();
    }
}
