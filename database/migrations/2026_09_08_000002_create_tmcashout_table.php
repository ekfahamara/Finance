<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tmcashout', function (Blueprint $table) {
            $table->char('c_org_payrecpt', 6)->default('KU0000');
            $table->char('i_inv_payrecpt', 30);
            $table->char('c_inv_payrecpt', 3)->default('MGJ');
            $table->date('d_inv_payrecpt');
            $table->string('e_inv_payrecpt', 255)->nullable();
            $table->char('c_busassc', 10)->nullable();
            $table->char('i_emp', 10)->default('-');
            $table->char('c_jour_stat', 1)->default('-');
            $table->char('c_org_jour', 6)->default('-');
            $table->char('i_jour', 20)->default('-');
            $table->string('i_entry', 30)->nullable();
            $table->dateTime('d_entry')->nullable();
            $table->char('c_org_id', 2)->default('CO');
            $table->char('c_cy_acct', 3)->default('IDR');
            $table->decimal('v_inv_payrecpt', 16, 2)->default(0);

            $table->unique(['c_org_payrecpt', 'i_inv_payrecpt'], 'ux_tmcashout_org_inv');
            $table->index('d_inv_payrecpt');
            $table->index('c_org_id');
            $table->index('c_busassc');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tmcashout');
    }
};
