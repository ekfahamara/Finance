<?php

namespace Database\Seeders;

use App\Models\Tmowner;
use Illuminate\Database\Seeder;

class TmownerSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/tmowner.csv');

        if (file_exists($path)) {
            $handle = fopen($path, 'r');
            if ($handle !== false) {
                fgetcsv($handle);
                while (($data = fgetcsv($handle)) !== false) {
                    if (count($data) >= 7) {
                        Tmowner::query()->updateOrCreate(
                            [
                                'c_trans' => $data[0],
                                'c_org_id' => $data[1],
                                'i_emp_own1' => $data[2] !== '' ? $data[2] : null,
                            ],
                            [
                                'c_trans' => $data[0],
                                'c_org_id' => $data[1],
                                'i_emp_own1' => $data[2] !== '' ? $data[2] : null,
                                'n_emp_own1' => $data[3] !== '' ? $data[3] : null,
                                'e_pos_own1' => $data[4] !== '' ? $data[4] : null,
                                'i_emp_own2' => $data[5] !== '' ? $data[5] : null,
                                'n_emp_own2' => $data[6] !== '' ? $data[6] : null,
                            ]
                        );
                    }
                }
                fclose($handle);
            }
        }

        $defaultOwners = [
            ['c_trans' => 'TRS', 'c_org_id' => 'CO', 'i_emp_own1' => '130008', 'n_emp_own1' => 'BAGIAN PEMBAYARAN GAJI (CASHOUT)', 'e_pos_own1' => 'BAGIAN PEMBAYARAN GAJI (CASHOUT)'],
            ['c_trans' => 'TRS', 'c_org_id' => 'CO', 'i_emp_own1' => '130001', 'n_emp_own1' => 'CITRA SARTIKA SARI (FINANCE MANAGER)', 'e_pos_own1' => 'FINANCE MANAGER'],
        ];

        foreach ($defaultOwners as $owner) {
            Tmowner::query()->updateOrCreate(
                ['c_trans' => $owner['c_trans'], 'c_org_id' => $owner['c_org_id'], 'i_emp_own1' => $owner['i_emp_own1']],
                $owner
            );
        }

        $this->command->info('TmownerSeeder selesai: '.Tmowner::query()->count().' baris.');
    }
}
