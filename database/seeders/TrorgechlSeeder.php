<?php

namespace Database\Seeders;

use App\Models\Trorgechl;
use Illuminate\Database\Seeder;

class TrorgechlSeeder extends Seeder
{
    /**
     * Import data dari trorgechl.csv (2 baris: IT, CF).
     * Header CSV: C_ORG_ECHL;E_ORG_ECHL (delimiter semicolon).
     */
    public function run(): void
    {
        $path = database_path('seeders/data/trorgechl.csv');

        if (! file_exists($path)) {
            $this->command->warn("File tidak ditemukan: {$path}");

            return;
        }

        Trorgechl::query()->truncate();

        $handle = fopen($path, 'r');

        if ($handle === false) {
            $this->command->error("Gagal membuka file: {$path}");

            return;
        }

        $firstLine = fgets($handle);
        rewind($handle);

        $delimiter = str_contains($firstLine ?: '', ';') ? ';' : ',';

        $header = fgetcsv($handle, 0, $delimiter);
        $rows = [];

        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (count($data) < 2) {
                continue;
            }

            $cOrgEchl = trim($data[0]);
            $eOrgEchl = trim($data[1]);

            if ($cOrgEchl === '') {
                continue;
            }

            $rows[] = [
                'c_org_echl' => $cOrgEchl,
                'e_org_echl' => $eOrgEchl,
            ];
        }

        fclose($handle);

        if (! empty($rows)) {
            Trorgechl::query()->insert($rows);
        }

        $this->command->info('TrorgechlSeeder selesai: '.Trorgechl::query()->count().' baris.');
    }
}
