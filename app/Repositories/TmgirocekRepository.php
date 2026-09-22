<?php

namespace App\Repositories;

use App\Models\Tmgirocek;
use Illuminate\Support\Collection;

class TmgirocekRepository
{
    /**
     * Mengambil daftar Giro / Cek yang siap cair.
     * Sesuai Query 23 FD.
     */
    public function getLookupGiroCek(?string $iBankAcct = null, ?string $search = null): Collection
    {
        $query = Tmgirocek::query()
            ->where('c_emp_appr', '-');

        if (filled($iBankAcct)) {
            $query->where('i_bank_acct', $iBankAcct);
        }

        if (filled($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('i_pay_cekbg', 'like', "%{$search}%")
                    ->orWhere('e_emp_appr', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('i_pay_cekbg')->get();
    }
}
