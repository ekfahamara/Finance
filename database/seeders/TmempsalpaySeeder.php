<?php

namespace Database\Seeders;

use App\Models\Tmempsalpay;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class TmempsalpaySeeder extends Seeder
{
    /**
     * Import data uji dari tmempsalpay.csv (500 baris) yang diberikan.
     * Header CSV: D_PROC_GAJI, C_ORG_CUR, I_INV_GAJI, C_BANK_GAJI, C_EMP_PAYLOC, V_EMP_TUNJGAJI, V_EMP_POTGAJI
     * Mendukung delimiter koma (,) maupun semicolon (;) dan angka format Indonesia (15.750.000,00).
     */
    public function run(): void
    {
        $path = database_path('seeders/data/tmempsalpay.csv');

        if (! file_exists($path)) {
            $this->command->warn("File tidak ditemukan: {$path}");

            return;
        }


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
            if (count($data) < 7) {
                continue;
            }

            if (trim($data[0]) === '') {
                continue;
            }

            // Hanya import data BCA.
            if (strtoupper(trim($data[3])) !== 'BCA') {
                continue;
            }

            $rows[] = [
                'd_proc_gaji' => Carbon::parse(trim($data[0]))->toDateString(),
                'c_org_cur' => trim($data[1]),
                'i_inv_gaji' => trim($data[2]),
                'c_bank_gaji' => trim($data[3]),
                'c_emp_payloc' => trim($data[4]),
                'v_emp_tunjgaji' => self::parseIdNumber($data[5]),
                'v_emp_potgaji' => self::parseIdNumber($data[6]),
            ];

            // Insert per 500 baris supaya tidak terlalu berat sekali jalan.
            if (count($rows) >= 500) {
                Tmempsalpay::query()->insert($rows);
                $rows = [];
            }
        }

        if (! empty($rows)) {
            Tmempsalpay::query()->insert($rows);
        }

        fclose($handle);

        $this->command->info('TmempsalpaySeeder selesai: '.Tmempsalpay::query()->count().' baris.');
    }

    /**
     * Parse angka format Indonesia ("15.750.000,00", "287.840", "0,00", "") menjadi float.
     */
    private static function parseIdNumber(?string $value): float|string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return 0;
        }

        // Hapus spasi non-breaking space yang kadang muncul dari Excel.
        $value = str_replace(["\u{00A0}", ' '], '', $value);

        // Format Indonesia: titik = ribuan, koma = desimal.
        $value = str_replace('.', '', $value);
        $value = str_replace(',', '.', $value);

        return is_numeric($value) ? $value : 0;
    }
}
