<?php

namespace App\Repositories;

use App\Models\TmCashout;

class TmCashoutRepository
{
    public function create(array $data): TmCashout
    {
        return TmCashout::query()->create($data);
    }

    public function findByNoBukti(string $iInvPayrecpt): ?TmCashout
    {
        return TmCashout::query()->where('i_inv_payrecpt', $iInvPayrecpt)->first();
    }

    public function update(string $iInvPayrecpt, array $data): bool
    {
        $cashout = $this->findByNoBukti($iInvPayrecpt);

        return $cashout ? $cashout->update($data) : false;
    }

    public function delete(string $iInvPayrecpt): bool
    {
        return (bool) TmCashout::query()->where('i_inv_payrecpt', $iInvPayrecpt)->delete();
    }
}
