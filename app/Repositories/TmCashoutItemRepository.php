<?php

namespace App\Repositories;

use App\Models\TmCashoutItem;
use Illuminate\Support\Collection;

class TmCashoutItemRepository
{
    public function create(array $data): TmCashoutItem
    {
        return TmCashoutItem::query()->create($data);
    }

    public function findByNoBukti(string $iInvPayrecpt): Collection
    {
        return TmCashoutItem::query()->where('i_inv_payrecpt', $iInvPayrecpt)->get();
    }

    public function updateByNoBukti(string $iInvPayrecpt, array $data): int
    {
        return TmCashoutItem::query()->where('i_inv_payrecpt', $iInvPayrecpt)->update($data);
    }

    public function deleteByNoBukti(string $iInvPayrecpt): int
    {
        return TmCashoutItem::query()->where('i_inv_payrecpt', $iInvPayrecpt)->delete();
    }
}
