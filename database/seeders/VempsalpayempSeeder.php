<?php

namespace Database\Seeders;

use App\Models\VempSalPayEmp;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class VempsalpayempSeeder extends Seeder
{
    /**
     * Import data dari vempsalpayemp.csv.
     * Mendukung delimiter koma (,) maupun semicolon (;) dan angka format Indonesia (5.750.000,00).
     * Header: I_EMP,D_PROC_GAJI,I_JOUR,C_ORG_ASAL,C_ORG_CUR,C_COST,C_EMP_PAY,C_BANK_GAJI,C_EMP_PAYLOC,V_EMP_TUNJGAJI,V_EMP_POTGAJI
     */
    public function run(): void
    {
        $path = database_path('seeders/data/vempsalpayemp.csv');

        if (! file_exists($path)) {
            $this->command->warn("File tidak ditemukan: {$path}");

            return;
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            $this->command->error("Gagal membuka file: {$path}");

            return;
        }

        VempSalPayEmp::query()->truncate();

        $firstLine = fgets($handle);
        rewind($handle);

        $delimiter = str_contains($firstLine ?: '', ';') ? ';' : ',';

        fgetcsv($handle, 0, $delimiter);

        $rows = [];

        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (count($data) < 11) {
                continue;
            }

            if (trim($data[0]) === '') {
                continue;
            }

            $rows[] = [
                'i_emp' => trim($data[0]),
                'd_proc_gaji' => Carbon::parse(trim($data[1]))->toDateString(),
                'i_jour' => trim($data[2]),
                'c_org_asal' => trim($data[3]),
                'c_org_cur' => trim($data[4]),
                'c_cost' => trim($data[5]) !== '' ? trim($data[5]) : null,
                'c_emp_pay' => trim($data[6]) !== '' ? (int) trim($data[6]) : null,
                'c_bank_gaji' => trim($data[7]),
                'c_emp_payloc' => trim($data[8]),
                'v_emp_tunjgaji' => self::parseIdNumber($data[9]),
                'v_emp_potgaji' => self::parseIdNumber($data[10]),
            ];

            if (count($rows) >= 500) {
                VempSalPayEmp::query()->insert($rows);
                $rows = [];
            }
        }

        if (! empty($rows)) {
            VempSalPayEmp::query()->insert($rows);
        }

        fclose($handle);

        $this->command->info(
            'VempsalpayempSeeder selesai: '
            .VempSalPayEmp::query()->count()
            .' baris.'
        );
    }

    /**
     * Parse angka format Indonesia ("5.750.000,00", "0,00", "0") menjadi float.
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
