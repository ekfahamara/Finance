<?php

namespace Database\Seeders;

use App\Models\Trpaymentseq;
use Illuminate\Database\Seeder;

class TrpaymentseqSeeder extends Seeder
{
    public function run(): void
    {
        $sequences = [
            ['c_org_id' => 'CO', 'c_genseq' => 'BB2605', 'i_genseq' => 0],
            ['c_org_id' => 'CO', 'c_genseq' => 'BB2606', 'i_genseq' => 0],
            ['c_org_id' => 'CO', 'c_genseq' => 'BB2607', 'i_genseq' => 0],
            ['c_org_id' => 'CO', 'c_genseq' => 'BB2608', 'i_genseq' => 0],
            ['c_org_id' => 'CO', 'c_genseq' => 'BB2609', 'i_genseq' => 0],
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
