<?php

namespace Database\Seeders;

use App\Models\Tmgirocek;
use Illuminate\Database\Seeder;

class TmgirocekSeeder extends Seeder
{
    public function run(): void
    {
        $giroCeks = [
            ['i_bank_acct' => '0012399881', 'i_pay_cekbg' => 'BG-2605-00101', 'c_emp_appr' => '-', 'e_emp_appr' => 'Bilyet Giro BCA Siap Cair', 'c_cy_acct' => 'IDR', 'v_inv_payrecpt' => 500000000, 'd_inv_payrecpt' => '2026-05-31'],
            ['i_bank_acct' => '0298811223', 'i_pay_cekbg' => 'BG-2605-00201', 'c_emp_appr' => '-', 'e_emp_appr' => 'Bilyet Giro BNI Siap Cair', 'c_cy_acct' => 'IDR', 'v_inv_payrecpt' => 450000000, 'd_inv_payrecpt' => '2026-05-31'],
            ['i_bank_acct' => '0388192837', 'i_pay_cekbg' => 'BG-2605-00301', 'c_emp_appr' => '-', 'e_emp_appr' => 'Bilyet Giro BRI Siap Cair', 'c_cy_acct' => 'IDR', 'v_inv_payrecpt' => 600000000, 'd_inv_payrecpt' => '2026-05-31'],
            ['i_bank_acct' => '131009988123', 'i_pay_cekbg' => 'BG-2605-00401', 'c_emp_appr' => '-', 'e_emp_appr' => 'Bilyet Giro Mandiri Siap Cair', 'c_cy_acct' => 'IDR', 'v_inv_payrecpt' => 350000000, 'd_inv_payrecpt' => '2026-05-31'],
        ];

        foreach ($giroCeks as $cek) {
            Tmgirocek::query()->updateOrCreate(
                ['i_bank_acct' => $cek['i_bank_acct'], 'i_pay_cekbg' => $cek['i_pay_cekbg']],
                $cek
            );
        }

        $this->command->info('TmgirocekSeeder selesai: '.Tmgirocek::query()->count().' baris.');
    }
}
