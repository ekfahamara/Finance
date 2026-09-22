<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tmcoh', function (Blueprint $table) {
            $table->char('c_org_id', 2);
            $table->char('c_bank', 10);
            $table->char('c_bank_accttype', 2);
            $table->string('i_bank_acct', 30);
            $table->char('c_cy_acct', 3)->default('IDR');
            $table->char('c_org_cur', 6);

            $table->index(['c_org_id', 'c_bank', 'i_bank_acct'], 'ix_tmcoh_bank_acct');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tmcoh');
    }
};
