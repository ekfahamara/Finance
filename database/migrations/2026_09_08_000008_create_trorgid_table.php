<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trorgid', function (Blueprint $table) {
            $table->char('c_org_id', 2);
            $table->char('c_org_idcur', 6);
            $table->string('n_org_id', 100)->nullable();

            $table->unique(['c_org_id', 'c_org_idcur'], 'ux_trorgid_org_cur');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trorgid');
    }
};
