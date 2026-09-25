<?php

namespace Database\Seeders;

use App\Models\VempSalPay;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class VempSalPaySeeder extends Seeder
{
    /**
     * Import data dari vempsalpay.csv.
     * Format lama (koma, 10 kolom): d_proc_gaji,i_jour,c_bank_gaji,c_emp_payloc,c_org_echl,c_org_cur,v_tot_tunjgaji,v_tot_potgaji,v_gaji_bersih,c_cost
     * Format baru (semicolon, 11 kolom): sama + kolom duplikat c_emp_payloc_2 di index 6 yang diabaikan,
     * serta angka format Indonesia (1.502.122).
     */
    public function run(): void
    {
        $path = database_path('seeders/data/vempsalpay.csv');

        if (! file_exists($path)) {
            $this->command->warn("File tidak ditemukan: {$path}");

            return;
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            $this->command->error("Gagal membuka file: {$path}");

            return;
        }

        VempSalPay::query()->truncate();

        $firstLine = fgets($handle);
        rewind($handle);

        $delimiter = str_contains($firstLine ?: '', ';') ? ';' : ',';

        fgetcsv($handle, 0, $delimiter);

        $rows = [];

        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (count($data) < 10) {
                continue;
            }

            if (trim($data[0]) === '') {
                continue;
            }

            if (count($data) >= 11) {
                // Format baru: index 6 adalah c_emp_payloc_2 (duplikat, diabaikan).
                $rows[] = [
                    'd_proc_gaji' => Carbon::parse(trim($data[0]))->toDateString(),
                    'i_jour' => trim($data[1]),
                    'c_bank_gaji' => trim($data[2]),
                    'c_emp_payloc' => trim($data[3]),
                    'c_org_echl' => trim($data[4]),
                    'c_org_cur' => trim($data[5]),
                    'v_emp_tunjgaji' => self::parseIdNumber($data[7]),
                    'v_emp_potgaji' => self::parseIdNumber($data[8]),
                    'v_gaji_bersih' => self::parseIdNumber($data[9]),
                    'c_cost' => trim($data[10]),
                ];
            } else {
                // Format lama (10 kolom).
                $rows[] = [
                    'd_proc_gaji' => Carbon::parse(trim($data[0]))->toDateString(),
                    'i_jour' => trim($data[1]),
                    'c_bank_gaji' => trim($data[2]),
                    'c_emp_payloc' => trim($data[3]),
                    'c_org_echl' => trim($data[4]),
                    'c_org_cur' => trim($data[5]),
                    'v_emp_tunjgaji' => self::parseIdNumber($data[6]),
                    'v_emp_potgaji' => self::parseIdNumber($data[7]),
                    'v_gaji_bersih' => self::parseIdNumber($data[8]),
                    'c_cost' => trim($data[9]),
                ];
            }

            if (count($rows) >= 500) {
                VempSalPay::query()->insert($rows);
                $rows = [];
            }
        }

        if (! empty($rows)) {
            VempSalPay::query()->insert($rows);
        }

        fclose($handle);

        $this->command->info(
            'VempSalPaySeeder selesai: '
            .VempSalPay::query()->count()
            .' baris.'
        );
    }

    /**
     * Parse angka format Indonesia ("1.502.122", "15.750.000,00", "0") menjadi float.
     */
    private static function parseIdNumber(?string $value): float|string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return 0;
        }

        $value = str_replace(["\u{00A0}", ' '], '', $value);
        $value = str_replace('.', '', $value);
        $value = str_replace(',', '.', $value);

        return is_numeric($value) ? $value : 0;
    }
}
