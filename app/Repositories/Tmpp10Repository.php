<?php

namespace App\Repositories;

use Illuminate\Support\Facades\DB;

/**
 * Akses tabel TMPP10 (master tipe PP10).
 */
class Tmpp10Repository
{
    /**
     * Tipe PP10 yang tersedia untuk dropdown dan validasi.
     *
     * @return array<int, string>
     */
    public function findDistinctTypes(): array
    {
        return DB::table('tmpp10')
            ->select('e_pp10')
            ->distinct()
            ->orderBy('e_pp10')
            ->pluck('e_pp10')
            ->map(fn ($value): string => strtoupper(trim((string) $value)))
            ->filter(fn (string $value): bool => $value !== '')
            ->unique()
            ->values()
            ->all();
    }
}
