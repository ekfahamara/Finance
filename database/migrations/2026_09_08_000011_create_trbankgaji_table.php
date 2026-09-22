<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trbankgaji', function (Blueprint $table) {
            $table->char('c_bank_gaji', 10)->unique();
            $table->string('n_bank', 100);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trbankgaji');
    }
};
