<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trpaymentseq', function (Blueprint $table) {
            $table->char('c_org_id', 2);
            $table->char('c_genseq', 15);
            $table->unsignedInteger('i_genseq')->default(0);
            $table->timestamps();

            $table->unique(['c_org_id', 'c_genseq'], 'ux_trpaymentseq_org_seq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trpaymentseq');
    }
};
