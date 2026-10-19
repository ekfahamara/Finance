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
        // (nama kolom memakai huruf kecil).
        Schema::create('themppl', function (Blueprint $table) {
            $table->date('d_proc_gaji')->nullable();
            $table->string('i_emp', 6)->nullable();
            $table->string('i_emp_ref', 30)->nullable();
            $table->string('i_bank_acct', 30)->nullable();
            $table->string('n_emp_pl', 50)->nullable();
            $table->string('n_bank', 50)->nullable();
            $table->string('a_bank', 100)->nullable();
            $table->decimal('v_emp_prdpay', 16, 2)->nullable();
            $table->string('c_org_cur', 6)->nullable();
            $table->string('c_sal_paystat', 3)->nullable();
            $table->string('c_org_payrecpt', 6)->nullable();
            $table->string('i_inv_payrecpt', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('themppl');
    }
};
