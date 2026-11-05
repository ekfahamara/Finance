<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trorgechl', function (Blueprint $table) {
            $table->string('c_org_echl', 10)->unique();
            $table->string('e_org_echl', 100);

            $table->index('c_org_echl');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trorgechl');
    }
    
};
