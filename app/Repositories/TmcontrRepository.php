<?php

namespace App\Repositories;

use App\Models\TmbdgtPlafond;
use App\Models\Tmcontr;
use App\Models\Vororg;
use Illuminate\Support\Facades\Cache;

final class TmcontrRepository
{
    public function findByContr(string $iContr, string $cOrgContr): ?Tmcontr
    {
        $contr = Tmcontr::query()
            ->where('i_contr', $iContr)
            ->where('c_org_contr', $cOrgContr)
            ->first();

        if ($contr) {
            return $contr;
        }

        $vororg = Vororg::query()
            ->where('c_org_cur', $cOrgContr)
            ->first();

        if ($vororg && $vororg->c_org_direktorat) {
            $contr = Tmcontr::query()
                ->where('i_contr', $iContr)
                ->where('c_org_contr', $vororg->c_org_direktorat)
                ->first();

            if ($contr) {
                return $contr;
            }
        }

        return Tmcontr::query()
            ->where('i_contr', $iContr)
            ->first();
    }

    /** @return array<string, string> */
    public function kontrakOptionsFor(string $orgContr): array
    {
        return Cache::remember("plafond:kontrak:{$orgContr}", now()->addHour(), function () use ($orgContr) {
            $kontrak = Tmcontr::query()
                ->where('c_org_contr', $orgContr)
                ->pluck('i_contr', 'i_contr')
                ->toArray();

            if (empty($kontrak)) {
                $vororg = Vororg::query()
                    ->where('c_org_cur', $orgContr)
                    ->first();

                if ($vororg && $vororg->c_org_direktorat) {
                    $kontrak = Tmcontr::query()
                        ->where('c_org_contr', $vororg->c_org_direktorat)
                        ->pluck('i_contr', 'i_contr')
                        ->toArray();
                }
            }

            if (empty($kontrak)) {
                $kontrak = Tmcontr::query()
                    ->pluck('i_contr', 'i_contr')
                    ->toArray();
            }

            $histori = TmbdgtPlafond::query()
                ->where('c_org', $orgContr)
                ->orWhere('c_org_contr', $orgContr)
                ->pluck('i_contr', 'i_contr')
                ->toArray();

            if (empty($histori)) {
                $histori = TmbdgtPlafond::query()->pluck('i_contr', 'i_contr')->toArray();
            }

            return array_unique(array_merge($kontrak, $histori));
        });
    }

    public static function flushCache(?string $orgContr = null): void
    {
        if ($orgContr) {
            Cache::forget("plafond:kontrak:{$orgContr}");
        } else {
            Cache::flush();
        }
    }
}
