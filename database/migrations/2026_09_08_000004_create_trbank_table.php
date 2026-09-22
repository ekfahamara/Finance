<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trbank', function (Blueprint $table) {
            $table->char('c_bank', 10)->unique();
            $table->string('n_bank', 100);
            $table->string('n_bank_branch', 100)->nullable();
            $table->string('a_bank', 255)->nullable();
            $table->string('n_city', 50)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trbank');
    }
};
