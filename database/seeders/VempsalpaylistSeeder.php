<?php

namespace Database\Seeders;

use App\Models\Vempsalpaylist;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class VempsalpaylistSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/vempsalpaylist.csv');

        if (! file_exists($path)) {
            $this->command->warn("File tidak ditemukan: {$path}");

            return;
        }

        $handle = fopen($path, 'r');
        $header = fgetcsv($handle);
        $rows = [];

        while (($data = fgetcsv($handle)) !== false) {
            if (count($data) < 10) {
                continue;
            }
        // Hanya import data BCA.
            if (! in_array(strtoupper(trim($data[1])), ['BCA', 'BNI', 'BRI', 'MANDIRI'])) {
                continue;
            }

            $rows[] = [
                'd_proc_gaji' => Carbon::parse($data[0])->toDateString(),
                'c_bank_gaji' => $data[1],
                'c_emp_payloc' => $data[2],
                'c_org_cur' => $data[3],
                'c_cost' => $data[4],
                'i_inv_gaji' => $data[5],
                'v_emp_gaji' => (float) $data[6],
                'c_org_id' => $data[7],
                'c_sal_paystat' => $data[8],
                'i_inv_payrecpt' => $data[9],
            ];

            if (count($rows) >= 500) {
                Vempsalpaylist::query()->insert($rows);
                $rows = [];
            }
        }

        if (! empty($rows)) {
            Vempsalpaylist::query()->insert($rows);
        }

        fclose($handle);

        $this->command->info('VempsalpaylistSeeder selesai: '.Vempsalpaylist::query()->count().' baris.');
    }
}
