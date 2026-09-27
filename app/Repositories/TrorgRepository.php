<?php

namespace App\Repositories;

use App\Models\Trorg;
use App\Models\Trorgechl;
use Illuminate\Support\Facades\Cache;

final class TrorgRepository
{
    public function findByOrgCur(string $cOrgCur): ?Trorg
    {
        return Trorg::query()->where('c_org_cur', $cOrgCur)->first();
    }

    /** @return array<string, string> */
    public function optionsForDropdown(): array
    {
        return Cache::remember('gaji:org_options', now()->addHour(), function () {
            return Trorg::query()
                ->orderBy('c_org_cur')
                ->get()
                ->mapWithKeys(fn ($item) => [
                    $item->c_org_cur => $item->c_org_cur.' || '.$item->n_org,
                ])
                ->toArray();
        });
    }

    public static function flushCache(): void
    {
        Cache::forget('gaji:org_options');
    }

    /**
     * @return array<string, string> c_org_echl => e_org_echl
     */
    public function eselonNameMap(): array
    {
        return Trorgechl::query()
            ->pluck('e_org_echl', 'c_org_echl')
            ->map(fn ($value) => trim((string) $value))
            ->all();
    }
}
