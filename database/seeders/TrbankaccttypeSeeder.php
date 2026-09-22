<?php

namespace Database\Seeders;

use App\Models\Trbankaccttype;
use Illuminate\Database\Seeder;

class TrbankaccttypeSeeder extends Seeder
{
    public function run(): void
    {
        $acctTypes = [
            ['c_acct_type' => '01', 'e_acct_type' => 'GIRO OPERASIONAL'],
            ['c_acct_type' => '02', 'e_acct_type' => 'TABUNGAN'],
            ['c_acct_type' => '03', 'e_acct_type' => 'DEPOSITO'],
        ];

        foreach ($acctTypes as $type) {
            Trbankaccttype::query()->updateOrCreate(['c_acct_type' => $type['c_acct_type']], $type);
        }

        $this->command->info('TrbankaccttypeSeeder selesai: '.Trbankaccttype::query()->count().' baris.');
    }
}
