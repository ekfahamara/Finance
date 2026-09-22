<?php

namespace Database\Seeders;

use App\Models\Tmcoh;
use Illuminate\Database\Seeder;

class TmcohSeeder extends Seeder
{
    public function run(): void
    {
        $cohs = [
            ['c_org_id' => 'CO', 'c_bank' => 'BCA', 'c_bank_accttype' => '01', 'i_bank_acct' => '0012399881', 'c_cy_acct' => 'IDR', 'c_org_cur' => 'KU0000'],
            ['c_org_id' => 'CO', 'c_bank' => 'BNI', 'c_bank_accttype' => '01', 'i_bank_acct' => '0298811223', 'c_cy_acct' => 'IDR', 'c_org_cur' => 'KU0000'],
            ['c_org_id' => 'CO', 'c_bank' => 'BRI', 'c_bank_accttype' => '01', 'i_bank_acct' => '0388192837', 'c_cy_acct' => 'IDR', 'c_org_cur' => 'KU0000'],
            ['c_org_id' => 'CO', 'c_bank' => 'MANDIRI', 'c_bank_accttype' => '01', 'i_bank_acct' => '131009988123', 'c_cy_acct' => 'IDR', 'c_org_cur' => 'KU0000'],
        ];

        foreach ($cohs as $coh) {
            Tmcoh::query()->updateOrCreate(
                ['c_org_id' => $coh['c_org_id'], 'c_bank' => $coh['c_bank'], 'i_bank_acct' => $coh['i_bank_acct']],
                $coh
            );
        }

        $this->command->info('TmcohSeeder selesai: '.Tmcoh::query()->count().' baris.');
    }
}
