<?php

namespace App\Repositories;

use App\Models\Tmemppl;
use Illuminate\Support\Collection;

class TmempplRepository
{
    public function create(array $data): Tmemppl
    {
        return Tmemppl::query()->create($data);
    }

    /**
     * Daftar baris PP10 beserta nama karyawan dan nama unit.
     *
     * @return Collection<int, object>
     */
    public function getDaftar(): Collection
    {
        return Tmemppl::query()
            ->from('tmemppl as a')
            ->leftJoin('tprrmempii as b', 'a.i_emp', '=', 'b.i_emp')
            ->leftJoin('trorg as c', 'a.c_org_cur', '=', 'c.c_org_cur')
            ->selectRaw('a.i_emp as nik')
            ->selectRaw('COALESCE(b.n_emp, a.i_emp) as nama_karyawan')
            ->selectRaw('a.n_emp_pl as nama_pl')
            ->selectRaw('a.i_acct_pl as no_rekening')
            ->selectRaw('a.n_bank_pl as bank')
            ->selectRaw('a.c_type as tipe')
            ->selectRaw('a.v_emp_prdpay as nilai')
            ->selectRaw('a.d_start as tgl_mulai')
            ->selectRaw('a.d_finish as tgl_selesai')
            ->selectRaw('a.c_org_cur as unit_kode')
            ->selectRaw('COALESCE(c.n_org, a.c_org_cur) as unit_nama')
            ->orderBy('a.i_emp')
            ->orderBy('a.d_start')
            ->get();
    }
}
