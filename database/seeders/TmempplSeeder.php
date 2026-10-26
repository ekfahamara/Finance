<?php

namespace Database\Seeders;

use App\Models\Tmemppl;
use Illuminate\Database\Seeder;

class TmempplSeeder extends Seeder
{
    /**
     * Data potongan karyawan (5 baris) berbasis data real yang sudah ada:
     * - NIK (i_emp) diambil dari tprrmempii (memenuhi FK tmemppl -> tprrmempii).
     * - ORG (c_org_cur) diambil dari nilai c_org_cur di tmempsalpay.
     * - Bank (n_bank_pl) memakai kode bank 3 karakter yang dipakai tmempsalpay.
     * - Periode aktif full tahun 2025 mengikuti rentang d_proc_gaji tmempsalpay.
     */
    public function run(): void
    {
        // Tmemppl::query()->truncate();

        // Tmemppl::query()->insert([
        //     [
        //         'i_emp' => 'EMP001',
        //         'c_org_cur' => 'CF1000',
        //         'n_emp_pl' => 'Andi Saputra',
        //         'i_acct_pl' => '1234567890',
        //         'n_bank_pl' => 'BRI',
        //         'c_type' => 'GAJI',
        //         'v_emp_prdpay' => 350000,
        //         'd_start' => '2025-01-01',
        //         'd_finish' => '2025-12-31',
        //     ],
        //     [
        //         'i_emp' => 'EMP002',
        //         'c_org_cur' => 'CF2000',
        //         'n_emp_pl' => 'Budi Kurniawan',
        //         'i_acct_pl' => '0987654321',
        //         'n_bank_pl' => 'BNI',
        //         'c_type' => 'GAJI',
        //         'v_emp_prdpay' => 275000,
        //         'd_start' => '2025-01-01',
        //         'd_finish' => '2025-12-31',
        //     ],
        //     [
        //         'i_emp' => 'EMP003',
        //         'c_org_cur' => 'IT1000',
        //         'n_emp_pl' => 'Citra Maharani',
        //         'i_acct_pl' => '1122334455',
        //         'n_bank_pl' => 'BBD',
        //         'c_type' => 'THR',
        //         'v_emp_prdpay' => 150000,
        //         'd_start' => '2025-01-01',
        //         'd_finish' => '2025-12-31',
        //     ],
        //     [
        //         'i_emp' => 'EMP004',
        //         'c_org_cur' => 'CF3000',
        //         'n_emp_pl' => 'Dedi Nugraha',
        //         'i_acct_pl' => '5566778899',
        //         'n_bank_pl' => 'BRI',
        //         'c_type' => 'THR',
        //         'v_emp_prdpay' => 200000,
        //         'd_start' => '2025-01-01',
        //         'd_finish' => '2025-12-31',
        //     ],
        //     [
        //         'i_emp' => 'EMP005',
        //         'c_org_cur' => 'IT2000',
        //         'n_emp_pl' => 'Eka Lestari',
        //         'i_acct_pl' => '6677889900',
        //         'n_bank_pl' => 'BNI',
        //         'c_type' => 'PENDIDIKAN',
        //         'v_emp_prdpay' => 500000,
        //         'd_start' => '2025-01-01',
        //         'd_finish' => '2025-12-31',
        //     ],
        // ]);

        $this->command->info(
            'TmempplSeeder selesai: '
            .Tmemppl::query()->count()
            .' baris.'
        );
    }
}