<?php

namespace Database\Seeders;

use App\Models\Trorgid;
use Illuminate\Database\Seeder;

class TrorgidSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/trorgid.csv');

        if (file_exists($path)) {
            $handle = fopen($path, 'r');
            $header = fgetcsv($handle);

            while (($data = fgetcsv($handle)) !== false) {
                if (count($data) < 2) {
                    continue;
                }

                Trorgid::query()->updateOrCreate(
                    [
                        'c_org_id' => $data[0],
                        'c_org_idcur' => $data[1],
                    ],
                    [
                        'n_org_id' => 'DIREKTORAT KEUANGAN / CASHOUT',
                    ]
                );
            }

            fclose($handle);
        } else {
            // Fallback default
            Trorgid::query()->updateOrCreate(
                ['c_org_id' => 'CO', 'c_org_idcur' => 'CO'],
                ['n_org_id' => 'DIREKTORAT KEUANGAN / CASHOUT']
            );
        }

        $this->command->info('TrorgidSeeder selesai: '.Trorgid::query()->count().' baris.');
    }
}
