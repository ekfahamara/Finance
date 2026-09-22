<?php

namespace App\Repositories;

use App\Models\Trbank;
use Illuminate\Support\Collection;

class TrbankRepository
{
    /**
     * Mengambil daftar bank tujuan.
     * Sesuai Query 31 FD.
     */
    public function getBankTujuanOptions(?string $search = null): Collection
    {
        $query = Trbank::query();

        if (filled($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('c_bank', 'like', "%{$search}%")
                    ->orWhere('n_bank', 'like', "%{$search}%")
                    ->orWhere('n_city', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('n_city')->orderBy('n_bank_branch')->get();
    }
}
