<?php

namespace Database\Seeders;

use App\Models\Trorg;
use Illuminate\Database\Seeder;

class TrorgSeeder extends Seeder
{
    /**
     * Import data uji dari trorg.csv (62 baris: CF + IT) yang diberikan.
     * Header CSV: C_ORG_CUR, N_ORG
     */
    public function run(): void
    {
        $path = database_path('seeders/data/trorg.csv');

        if (! file_exists($path)) {
            $this->command->warn("File tidak ditemukan: {$path}");

            return;
        }

        Trorg::query()->truncate();

        $handle = fopen($path, 'r');
        $header = fgetcsv($handle);
        $rows = [];

        while (($data = fgetcsv($handle)) !== false) {
            if (count($data) < 2 || trim($data[0]) === '') {
                continue;
            }

            $rows[] = [
                'c_org_cur' => trim($data[0]),
                'n_org' => trim($data[1]),
            ];
        }

        fclose($handle);

        if (! empty($rows)) {
            Trorg::query()->insert($rows);
        }

        $this->command->info('TrorgSeeder selesai: '.Trorg::query()->count().' baris.');
    }
}
