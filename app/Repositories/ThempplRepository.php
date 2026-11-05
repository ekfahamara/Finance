<?php

namespace App\Repositories;

use App\Models\Themppl;
use Illuminate\Support\Facades\DB;

class ThempplRepository
{
    /**
     * NIK yang untuk tanggal proses gaji yang sama sudah pernah
     * diproses ke THEMPL (kaidah duplikat: tanggal + NIK).
     *
     * @param  array<int, string>  $niks
     * @return array<int, string>
     */
    public function existingNiks(
        string $tanggalProsesGaji,
        array $niks
    ): array {
        if ($niks === []) {
            return [];
        }

        return Themppl::query()
            ->whereDate('d_proc_gaji', $tanggalProsesGaji)
            ->whereIn('i_emp', $niks)
            ->pluck('i_emp')
            ->map(fn ($value) => strtoupper(trim((string) $value)))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Simpan seluruh baris potongan sekaligus (all-or-nothing).
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function insertRows(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        DB::transaction(fn () => Themppl::query()->insert($rows));

        return count($rows);
    }
}
