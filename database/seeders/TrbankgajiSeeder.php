<?php

namespace Database\Seeders;

use App\Models\Trbankgaji;
use Illuminate\Database\Seeder;

class TrbankgajiSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/trbankgaji.csv');

        if (file_exists($path)) {
            $handle = fopen($path, 'r');
            $header = fgetcsv($handle);

            while (($data = fgetcsv($handle)) !== false) {
                if (count($data) < 2) {
                    continue;
                }

                Trbankgaji::query()->updateOrCreate(
                    ['c_bank_gaji' => $data[0]],
                    ['n_bank' => $data[1]]
                );
            }

            fclose($handle);
        } else {
            // Fallback default
            Trbankgaji::query()->updateOrCreate(
                ['c_bank_gaji' => 'BNI'],
                ['n_bank' => 'BANK NEGARA INDONESIA']
            );
        }

        $this->command->info('TrbankgajiSeeder selesai: '.Trbankgaji::query()->count().' baris.');
    }
}
