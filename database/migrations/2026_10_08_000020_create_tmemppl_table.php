<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tmemppl', function (Blueprint $table) {
            $table->char('i_emp', 6);
            $table->char('n_emp_pl', 100);
            $table->char('i_acct_pl', 20);
            $table->char('n_bank_pl', 3);
            $table->char('c_type', 10);
            $table->decimal('v_emp_prdpay', 16, 2)->default(0);
            $table->date('d_start');
            $table->date('d_finish');

            $table->index('i_emp');
            $table->index('c_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tmemppl');
    }
};
