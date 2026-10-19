<?php

namespace App\Repositories;

use App\Models\Tmcoh;
use Illuminate\Support\Collection;

class TmcohRepository
{
    /**
     * Mengambil daftar Rekening Sumber Pembayaran untuk modal lookup.
     * Sesuai Query 22 FD.
     */
    public function getLookupRekeningBayar(?string $search = null): Collection
    {
        $query = Tmcoh::query()
            ->from('tmcoh as a')
            ->leftJoin('trbank as b', 'a.c_bank', '=', 'b.c_bank')
            ->leftJoin('trbankaccttype as c', 'a.c_bank_accttype', '=', 'c.c_acct_type')
            ->selectRaw('c.c_acct_type as jenis_kode')
            ->selectRaw('c.e_acct_type as jenis')
            ->selectRaw('COALESCE(b.n_bank, a.c_bank) as nama_bank')
            ->selectRaw('a.c_bank as kode_bank')
            ->selectRaw('a.c_bank_accttype as kode_jenis_rekening')
            ->selectRaw('a.i_bank_acct as nomor_rekening')
            ->selectRaw('a.c_cy_acct as valuta')
            ->selectRaw('a.c_org_cur as unit_org')
            ->where('a.i_bank_acct', '<>', '-');

        if (filled($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('a.i_bank_acct', 'like', "%{$search}%")
                    ->orWhere('b.n_bank', 'like', "%{$search}%")
                    ->orWhere('a.c_bank', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('a.c_bank')->get();
    }
}
