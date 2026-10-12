<?php

namespace Database\Seeders;

use App\Models\Themppl;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ThempplSeeder extends Seeder
{
    /**
     * Import data dari themppl.csv bila tersedia.
     * Format: D_PROC_GAJI;I_EMP;I_EMP_REF;I_BANK_ACCT;N_EMP_PL;N_BANK;A_BANK;V_EMP_PRDPAY;C_ORG_CUR;C_SAL_PAYSTAT;C_ORG_PAYRECPT;I_INV_PAYRECPT
     * Mendukung delimiter koma (,) maupun semicolon (;) dan angka format Indonesia (15.750.000,00).
     */
    public function run(): void
    {
        $path = database_path('seeders/data/themppl.csv');

        if (! file_exists($path)) {
            $this->command->warn("File tidak ditemukan: {$path}");

            return;
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            $this->command->error("Gagal membuka file: {$path}");

            return;
        }

        Themppl::query()->truncate();

        $firstLine = fgets($handle);
        rewind($handle);

        $delimiter = str_contains($firstLine ?: '', ';') ? ';' : ',';

        fgetcsv($handle, 0, $delimiter);

        $rows = [];

        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (count($data) < 2) {
                continue;
            }

            if (trim($data[0] ?? '') === '' && trim($data[1] ?? '') === '') {
                continue;
            }

            $rows[] = [
                'D_PROC_GAJI' => trim($data[0] ?? '') !== '' ? Carbon::parse(trim($data[0]))->toDateString() : null,
                'I_EMP' => trim($data[1] ?? '') !== '' ? trim($data[1]) : null,
                'I_EMP_REF' => trim($data[2] ?? '') !== '' ? trim($data[2]) : null,
                'I_BANK_ACCT' => trim($data[3] ?? '') !== '' ? trim($data[3]) : null,
                'N_EMP_PL' => trim($data[4] ?? '') !== '' ? trim($data[4]) : null,
                'N_BANK' => trim($data[5] ?? '') !== '' ? trim($data[5]) : null,
                'A_BANK' => trim($data[6] ?? '') !== '' ? trim($data[6]) : null,
                'V_EMP_PRDPAY' => self::parseIdNumber($data[7] ?? null),
                'C_ORG_CUR' => trim($data[8] ?? '') !== '' ? trim($data[8]) : null,
                'C_SAL_PAYSTAT' => trim($data[9] ?? '') !== '' ? trim($data[9]) : null,
                'C_ORG_PAYRECPT' => trim($data[10] ?? '') !== '' ? trim($data[10]) : null,
                'I_INV_PAYRECPT' => trim($data[11] ?? '') !== '' ? trim($data[11]) : null,
            ];

            if (count($rows) >= 500) {
                Themppl::query()->insert($rows);
                $rows = [];
            }
        }

        if (! empty($rows)) {
            Themppl::query()->insert($rows);
        }

        fclose($handle);

        $this->command->info(
            'ThempplSeeder selesai: '
            .Themppl::query()->count()
            .' baris.'
        );
    }

    /**
     * Parse angka format Indonesia ("15.750.000,00", "0,00", "0") menjadi float.
     */
    private static function parseIdNumber(?string $value): float|string|null
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $value = str_replace(["\u{00A0}", ' '], '', $value);
        $value = str_replace('.', '', $value);
        $value = str_replace(',', '.', $value);

        return is_numeric($value) ? $value : null;
    }
}
