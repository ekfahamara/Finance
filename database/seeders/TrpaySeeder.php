<?php

namespace Database\Seeders;

use App\Models\Trpay;
use Illuminate\Database\Seeder;

class TrpaySeeder extends Seeder
{
    public function run(): void
    {
        $payMethods = [
            ['c_pay' => 'TRF', 'e_pay' => 'TRANSFER BANK'],
            ['c_pay' => 'TUN', 'e_pay' => 'TUNAI / KAS'],
            ['c_pay' => 'CHK', 'e_pay' => 'CEK / BILYET GIRO'],
        ];

        foreach ($payMethods as $pay) {
            Trpay::query()->updateOrCreate(['c_pay' => $pay['c_pay']], $pay);
        }

        $this->command->info('TrpaySeeder selesai: '.Trpay::query()->count().' baris.');
    }
}
