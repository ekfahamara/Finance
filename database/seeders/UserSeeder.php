<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Hanya untuk database lokal/tes. Di Oracle PTDI akun diisi di TMGAJIADM oleh tim.
        User::query()->firstOrCreate(
            ['i_gaji_admemail' => 'admin@admin.com'],
            [
                'n_gaji_admname' => 'Administrator',
                'c_gaji_admpswd' => Hash::make('password'),
                'd_gaji_emailverif' => now(),
            ]
        );
    }
}
