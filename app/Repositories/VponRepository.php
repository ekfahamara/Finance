<?php

namespace App\Repositories;

use App\Models\TmbdgtPlafond;
use App\Models\Vpon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

final class VponRepository
{
    public function findByVersion(string $cPgmVer): ?Vpon
    {
        return Vpon::query()
            ->where('c_pgm_ver', $cPgmVer)
            ->first();
    }

    /** @return array<string, string> */
    public function optionsForDropdown(): array
    {
        return Cache::remember('plafond:pon_options', now()->addHour(), function () {
            $master = Vpon::query()
                ->select(['c_pgm', 'c_pgm_sub', 'c_pgm_ver', 'c_pgm_veract', 'c_cost_hpp', 'e_pgm'])
                ->where('c_pgm_veract', 'OPN')
                ->orderBy('c_pgm_ver')
                ->get()
                ->unique('c_pgm_ver')
                ->mapWithKeys(fn ($item) => [
                    $item->c_pgm_ver => $item->c_pgm.'-'.$item->c_pgm_sub.'-'.$item->c_pgm_ver.' || '.$item->e_pgm,
                ])
                ->toArray();

            $histori = TmbdgtPlafond::query()
                ->whereNotNull('c_pgm_ver')
                ->distinct()
                ->pluck('c_pgm_ver')
                ->mapWithKeys(fn ($code) => [
                    $code => $code.' || DOKUMEN PON HISTORIS',
                ])
                ->toArray();

            $merged = array_replace($histori, $master);
            ksort($merged);

            return $merged;
        });
    }

    public static function flushCache(): void
    {
        Cache::forget('plafond:pon_options');
    }

    /**
     * Mengambil daftar PON untuk modal lookup Pembayaran Gaji.
     * Sesuai Query 18 FD.
     */
    public function getLookupPon(?string $search = null): Collection
    {
        $query = Vpon::query()
            ->select('c_pgm', 'c_pgm_sub', 'c_pgm_ver', 'e_pgm')
            ->where('c_pgm_ver', '<>', '---');

        if (filled($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('c_pgm', 'like', "%{$search}%")
                    ->orWhere('c_pgm_sub', 'like', "%{$search}%")
                    ->orWhere('c_pgm_ver', 'like', "%{$search}%")
                    ->orWhere('e_pgm', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('c_pgm')->orderBy('c_pgm_ver')->get();
    }
}
