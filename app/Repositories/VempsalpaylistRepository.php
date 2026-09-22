<?php

namespace App\Repositories;

use App\Models\Vempsalpaylist;
use Illuminate\Support\Collection;

class VempsalpaylistRepository
{
    public function exists(): bool
    {
        return Vempsalpaylist::query()->exists();
    }

    /**
     * Mengambil daftar bukti gaji yang siap diproses dari VEMPSALPAYLIST.
     * Sesuai Query 04 FD.
     */
    public function getDaftarBuktiGaji(
        ?string $tglDari = null,
        ?string $tglSampai = null,
        ?string $bank = null,
        ?string $namaBank = null,
        string $orgId = 'CO',
    ): Collection {
        $query = Vempsalpaylist::query()
            ->from('vempsalpaylist as a')
            ->join('trorgid as b', 'a.c_org_id', '=', 'b.c_org_id')
            ->join('trbankgaji as c', 'a.c_bank_gaji', '=', 'c.c_bank_gaji')
            ->selectRaw('a.d_proc_gaji as tgl_gaji')
            ->selectRaw('a.c_bank_gaji as bank_kode')
            ->selectRaw('c.n_bank as bank_nama')
            ->selectRaw('SUM(a.v_emp_gaji) as jumlah')
            ->selectRaw('COUNT(*) as total_unit')
            ->where('b.c_org_idcur', $orgId)
            ->whereIn('a.c_sal_paystat', ['-', 'TRN', 'TR']);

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
}
