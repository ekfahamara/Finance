<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            TrchartacctSeeder::class,
            Tmpp10Seeder::class,
            VponSeeder::class,
            TmcontrSeeder::class,
            VororgSeeder::class,
            TmbdgtPlafondSeeder::class,
            TrorgSeeder::class,
            TrorgechlSeeder::class,
            TmempsalpaySeeder::class,
            PembayaranGajiSeeder::class,
            CollectingGajiSeeder::class,
            TmempplSeeder::class,
            Tmpp10Seeder::class,
            ThempplSeeder::class,
        ]);
    }
}
