<?php

namespace Database\Seeders;

use App\Models\Tmemppl;
use Illuminate\Database\Seeder;

class TmempplSeeder extends Seeder
{
   
    public function run(): void
    {
        // Tmemppl::query()->truncate();


        $this->command->info(
            'TmempplSeeder selesai: '
            .Tmemppl::query()->count()
            .' baris.'
        );
    }
}