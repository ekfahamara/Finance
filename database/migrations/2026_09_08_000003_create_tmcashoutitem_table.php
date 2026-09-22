<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tmcashoutitem', function (Blueprint $table) {
            $table->char('c_org_payrecpt', 6);
            $table->char('i_inv_payrecpt', 30);
            $table->char('c_org_ref', 6)->nullable();
            $table->string('i_inv_payrecref', 30)->nullable();
            $table->char('c_org_req', 6)->nullable();
            $table->char('c_cost', 3)->nullable();
            $table->char('c_inv_pay', 3)->nullable();
            $table->string('i_inv_payckbglc', 30)->nullable();
            $table->date('d_inv')->nullable();
            $table->char('c_pay', 3)->nullable();
            $table->char('c_bank', 10)->nullable();
            $table->string('i_bank_acct', 30)->nullable();
            $table->char('c_bank_accttype', 2)->nullable();
            $table->char('c_cy_acct', 3)->default('IDR');
            $table->char('c_pgm', 10)->nullable();
            $table->char('c_pgm_sub', 10)->nullable();
            $table->char('c_pgm_ver', 10)->nullable();
            $table->char('c_cy', 3)->default('IDR');
            $table->decimal('v_inv', 16, 2)->default(0);
            $table->decimal('v_cy_conv', 10, 4)->default(1.0);
            $table->decimal('v_inv_payrecpt', 16, 2)->default(0);
            $table->decimal('v_idr', 16, 2)->default(0);
            $table->char('c_cost_dbcr', 1)->default('D');
            $table->decimal('v_inv_srce', 16, 2)->default(0);
            $table->string('e_inv_precptitm', 255)->nullable();
            $table->char('c_cost_cntl', 1)->default('-');
            $table->string('i_pay_check', 30)->nullable();
            $table->string('i_bank_note', 30)->nullable();
            $table->date('d_bank_note')->nullable();

            $table->index(['c_org_payrecpt', 'i_inv_payrecpt'], 'ix_tmcashoutitem_inv');
            $table->index('d_inv');
            $table->index('c_bank');
            $table->index('c_pay');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tmcashoutitem');
    }
};
