<?php

namespace App\Repositories;

use App\Models\Tprrmempii;

class TprrmempiiRepository
{
    /**
     * Cari karyawan berdasarkan NIK, case-insensitive
     * (EMP001 sama dengan emp001).
     */
    public function findByNik(?string $nik): ?Tprrmempii
    {
        $nik = strtoupper(trim((string) $nik));

        if ($nik === '') {
            return null;
        }

        return Tprrmempii::query()
            ->whereRaw('UPPER(i_emp) = ?', [$nik])
            ->first();
    }
}
