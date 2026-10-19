<?php

namespace Database\Seeders;

use App\Models\Themppl;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ThempplSeeder extends Seeder
{
    /**
     * Import data dari themppl.csv bila tersedia.
     * Format: d_proc_gaji;i_emp;i_emp_ref;i_bank_acct;n_emp_pl;n_bank;a_bank;v_emp_prdpay;c_org_cur;c_sal_paystat;c_org_payrecpt;i_inv_payrecpt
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
                'd_proc_gaji' => trim($data[0] ?? '') !== '' ? Carbon::parse(trim($data[0]))->toDateString() : null,
                'i_emp' => trim($data[1] ?? '') !== '' ? trim($data[1]) : null,
                'i_emp_ref' => trim($data[2] ?? '') !== '' ? trim($data[2]) : null,
                'i_bank_acct' => trim($data[3] ?? '') !== '' ? trim($data[3]) : null,
                'n_emp_pl' => trim($data[4] ?? '') !== '' ? trim($data[4]) : null,
                'n_bank' => trim($data[5] ?? '') !== '' ? trim($data[5]) : null,
                'a_bank' => trim($data[6] ?? '') !== '' ? trim($data[6]) : null,
                'v_emp_prdpay' => self::parseIdNumber($data[7] ?? null),
                'c_org_cur' => trim($data[8] ?? '') !== '' ? trim($data[8]) : null,
                'c_sal_paystat' => trim($data[9] ?? '') !== '' ? trim($data[9]) : null,
                'c_org_payrecpt' => trim($data[10] ?? '') !== '' ? trim($data[10]) : null,
                'i_inv_payrecpt' => trim($data[11] ?? '') !== '' ? trim($data[11]) : null,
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
