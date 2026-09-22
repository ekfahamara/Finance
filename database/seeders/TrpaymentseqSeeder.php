<?php

namespace Database\Seeders;

use App\Models\Trpaymentseq;
use Illuminate\Database\Seeder;

class TrpaymentseqSeeder extends Seeder
{
    public function run(): void
    {
        $sequences = [
            ['c_org_id' => 'CO', 'c_genseq' => 'BB-202605', 'i_genseq' => 0],
            ['c_org_id' => 'CO', 'c_genseq' => 'BB-202606', 'i_genseq' => 0],
            ['c_org_id' => 'CO', 'c_genseq' => 'BB-202607', 'i_genseq' => 0],
            ['c_org_id' => 'CO', 'c_genseq' => 'BB-202608', 'i_genseq' => 0],
            ['c_org_id' => 'CO', 'c_genseq' => 'BB-202609', 'i_genseq' => 0],
        ];

        foreach ($sequences as $seq) {
            Trpaymentseq::query()->updateOrCreate(
                ['c_org_id' => $seq['c_org_id'], 'c_genseq' => $seq['c_genseq']],
                $seq
            );
        }

        $this->command->info('TrpaymentseqSeeder selesai: '.Trpaymentseq::query()->count().' baris.');
    }
}
