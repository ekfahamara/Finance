<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trpay', function (Blueprint $table) {
            $table->char('c_pay', 3)->unique();
            $table->string('e_pay', 50);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trpay');
    }
};
