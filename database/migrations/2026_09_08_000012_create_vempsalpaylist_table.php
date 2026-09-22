<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vempsalpaylist', function (Blueprint $table) {
            $table->date('d_proc_gaji');
            $table->char('c_bank_gaji', 10);
            $table->char('c_emp_payloc', 10);
            $table->char('c_org_cur', 10);
            $table->char('c_cost', 10);
            $table->string('i_inv_gaji', 30);
            $table->decimal('v_emp_gaji', 16, 2)->default(0);
            $table->char('c_org_id', 10)->default('CO');
            $table->char('c_sal_paystat', 10)->default('-');
            $table->string('i_inv_payrecpt', 30)->default('-');

            $table->index('d_proc_gaji');
            $table->index('c_bank_gaji');
            $table->index('c_org_id');
            $table->index('c_sal_paystat');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vempsalpaylist');
    }
};
