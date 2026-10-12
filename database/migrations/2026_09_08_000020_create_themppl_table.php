<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Guard: tabel bisa sudah dibuat manual via phpMyAdmin pada DB lama.
        // Untuk user baru (migrate:fresh) guard ini tidak berpengaruh.
        if (Schema::hasTable('themppl')) {
            return;
        }

        // Struktur 1:1 dengan tabel themppl di database lama
        // (nama kolom huruf besar dipertahankan apa adanya).
        Schema::create('themppl', function (Blueprint $table) {
            $table->date('D_PROC_GAJI')->nullable();
            $table->string('I_EMP', 6)->nullable();
            $table->string('I_EMP_REF', 30)->nullable();
            $table->string('I_BANK_ACCT', 30)->nullable();
            $table->string('N_EMP_PL', 50)->nullable();
            $table->string('N_BANK', 50)->nullable();
            $table->string('A_BANK', 100)->nullable();
            $table->decimal('V_EMP_PRDPAY', 16, 2)->nullable();
            $table->string('C_ORG_CUR', 6)->nullable();
            $table->string('C_SAL_PAYSTAT', 3)->nullable();
            $table->string('C_ORG_PAYRECPT', 6)->nullable();
            $table->string('I_INV_PAYRECPT', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('themppl');
    }
};
