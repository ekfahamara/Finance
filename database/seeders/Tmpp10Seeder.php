<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class Tmpp10Seeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['c_cost' => '50A', 'e_pp10' => 'GAJI'],
            ['c_cost' => '50A', 'e_pp10' => 'KOPERASI'],
            ['c_cost' => '50G', 'e_pp10' => 'THR'],
            ['c_cost' => '50H', 'e_pp10' => 'TBP'],
        ];

        foreach ($rows as $row) {
            DB::table('tmpp10')->updateOrInsert(
                [
                    'c_cost' => $row['c_cost'],
                    'e_pp10' => $row['e_pp10'],
                ],
                $row
            );
        }

        $this->command->info('Tmpp10Seeder selesai: '.DB::table('tmpp10')->count().' baris.');
    }
}
