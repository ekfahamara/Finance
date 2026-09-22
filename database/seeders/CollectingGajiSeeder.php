<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class CollectingGajiSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            VempSalPaySeeder::class,
            VempsalpayempSeeder::class,
            TprrmempiiSeeder::class,
        ]);
    }
}
