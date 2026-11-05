<?php

namespace App\Repositories;

use App\Models\Tmowner;
use Illuminate\Support\Collection;

class TmownerRepository
{
    /**
     * Mengambil penanggung jawab gaji.
     * Sesuai Query 26 FD.
     */
    public function getPenanggungJawabOptions(): Collection
    {
        return Tmowner::query()
            ->where('c_trans', 'TRS')
            ->where('c_org_id', 'CO')
            ->get();
    }

    public function findOtorisator(): Collection
    {
        return Tmowner::query()
            ->select(['i_emp_own1', 'n_emp_own1', 'e_pos_own1'])
            ->where('c_trans', 'TRS')
            ->where('c_org_id', 'CO')
            ->orderBy('i_emp_own1')
            ->get();
    }

    public function findOriginator(): Collection
    {
        return Tmowner::query()
            ->select(['i_emp_own2', 'n_emp_own2'])
            ->where('c_trans', 'UPH')
            ->where('c_org_id', 'CO')
            ->orderBy('i_emp_own2')
            ->get();
    }

    public function findDisetujui(): Collection
    {
        return Tmowner::query()
            ->select(['i_emp_own2', 'n_emp_own2'])
            ->where('c_trans', 'TR6')
            ->where('c_org_id', 'CO')
            ->orderBy('i_emp_own2')
            ->get();
    }
}

if (! class_exists('App\Repositories\TmOwnerRepository', false)) {
    class_alias(TmownerRepository::class, 'App\Repositories\TmOwnerRepository');
}
