<?php

namespace Database\Seeders;

use App\Models\Tprrmempii;
use Illuminate\Database\Seeder;

class TprrmempiiSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/tprrmempii.csv');

        if (! file_exists($path)) {
            $this->command->warn("File tidak ditemukan: {$path}");

            return;
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            $this->command->error("Gagal membuka file: {$path}");

            return;
        }

        fgetcsv($handle);
        $rows = [];

        while (($data = fgetcsv($handle)) !== false) {
            if (count($data) < 2) {
                continue;
            }

            $rows[] = [
                'i_emp' => $data[0],
                'n_emp' => $data[1],
            ];

            if (count($rows) >= 500) {
                Tprrmempii::query()->upsert($rows, ['i_emp'], ['n_emp']);
                $rows = [];
            }
        }

        if (! empty($rows)) {
            Tprrmempii::query()->upsert($rows, ['i_emp'], ['n_emp']);
        }

        fclose($handle);

        $this->command->info('TprrmempiiSeeder selesai: '.Tprrmempii::query()->count().' baris.');
    }
}
