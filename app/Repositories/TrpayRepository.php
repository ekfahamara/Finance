<?php

namespace App\Repositories;

use App\Models\Trpay;
use Illuminate\Support\Collection;

class TrpayRepository
{
    /**
     * Mengambil opsi cara pembayaran.
     * Sesuai Query 24 FD.
     */
    public function getCaraPembayaranOptions(): Collection
    {
        return Trpay::query()
            ->where('c_pay', 'like', 'T%')
            ->orWhere('c_pay', 'like', 'C%')
            ->orderBy('c_pay')
            ->get();
    }
}
