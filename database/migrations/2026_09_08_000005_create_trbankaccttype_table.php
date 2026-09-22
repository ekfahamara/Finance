<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trbankaccttype', function (Blueprint $table) {
            $table->char('c_acct_type', 2)->unique();
            $table->string('e_acct_type', 50);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trbankaccttype');
    }
};
