<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tmgirocek', function (Blueprint $table) {
            $table->string('i_bank_acct', 30);
            $table->string('i_pay_cekbg', 30);
            $table->char('c_emp_appr', 1)->default('-');
            $table->string('e_emp_appr', 100)->nullable();
            $table->char('c_cy_acct', 3)->default('IDR');
            $table->decimal('v_inv_payrecpt', 16, 2)->default(0);
            $table->date('d_inv_payrecpt')->nullable();

            $table->index(['i_bank_acct', 'c_emp_appr'], 'ix_tmgirocek_acct_appr');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tmgirocek');
    }
};
