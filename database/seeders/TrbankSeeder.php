<?php

namespace Database\Seeders;

use App\Models\Trbank;
use Illuminate\Database\Seeder;

class TrbankSeeder extends Seeder
{
    public function run(): void
    {
        $banks = [
            ['c_bank' => 'BCA', 'n_bank' => 'BANK CENTRAL ASIA TBK', 'n_bank_branch' => 'KCU BANDUNG', 'a_bank' => 'JL. ASIA AFRIKA NO. 122', 'n_city' => 'BANDUNG'],
            ['c_bank' => 'BNI', 'n_bank' => 'BANK NEGARA INDONESIA (PERSERO) TBK', 'n_bank_branch' => 'KC PERINTIS KEMERDEKAAN', 'a_bank' => 'JL. PERINTIS KEMERDEKAAN NO. 3', 'n_city' => 'BANDUNG'],
            ['c_bank' => 'BRI', 'n_bank' => 'BANK RAKYAT INDONESIA (PERSERO) TBK', 'n_bank_branch' => 'KC BANDUNG DEWI SARTIKA', 'a_bank' => 'JL. DEWI SARTIKA NO. 10', 'n_city' => 'BANDUNG'],
            ['c_bank' => 'MANDIRI', 'n_bank' => 'BANK MANDIRI (PERSERO) TBK', 'n_bank_branch' => 'KC BANDUNG SURAPATI', 'a_bank' => 'JL. SURAPATI NO. 55', 'n_city' => 'BANDUNG'],
        ];

        foreach ($banks as $bank) {
            Trbank::query()->updateOrCreate(['c_bank' => $bank['c_bank']], $bank);
        }

        $this->command->info('TrbankSeeder selesai: '.Trbank::query()->count().' baris.');
    }
}
