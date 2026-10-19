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

        // firstOrCreate: seed sekali, edit manual setelahnya aman dari timpa.
        // TODO(PP10): jika unit sudah memakai data HR asli, putus kolom
        // c_org_cur dari seeder ini agar re-seed tidak menambah baris dummy.
        while (($data = fgetcsv($handle)) !== false) {
            if (count($data) < 2 || trim((string) ($data[0] ?? '')) === '') {
                continue;
            }

            $unit = isset($data[2]) && trim((string) $data[2]) !== ''
                ? trim((string) $data[2])
                : null; //38-40 nanti dihapus

            $emp = Tprrmempii::query()->firstOrCreate(
                ['i_emp' => trim((string) $data[0])],
                [
                    'i_emp' => trim((string) $data[0]),
                    'n_emp' => trim((string) ($data[1] ?? '')),
                    'c_org_cur' => $unit, //47 nanti dihapus
                ]
            );

            // Isi unit yang masih kosong saja; nilai manual tidak ditimpa.
            if ($emp->c_org_cur === null && $unit !== null) {
                $emp->update(['c_org_cur' => $unit]);
            } //51-54 nanti dihapus
        }

        fclose($handle);

        $this->command->info('TprrmempiiSeeder selesai: '.Tprrmempii::query()->count().' baris.');
    }
}
