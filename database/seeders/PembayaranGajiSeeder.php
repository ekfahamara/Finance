<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class PembayaranGajiSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            TrbankSeeder::class,
            TrbankaccttypeSeeder::class,
            TrpaySeeder::class,
            TmownerSeeder::class,
            TrorgidSeeder::class,
            TmcohSeeder::class,
            TmgirocekSeeder::class,
            TrpaymentseqSeeder::class,
            TrbankgajiSeeder::class,
            VempsalpaylistSeeder::class,
        ]);
    }
}
