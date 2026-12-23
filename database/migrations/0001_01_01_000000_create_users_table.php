<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Akun login (skema DBADMSI di Oracle PTDI; di server tabel sudah ada).
        if (! Schema::hasTable('tmgajiadm')) {
            Schema::create('tmgajiadm', function (Blueprint $table) {
                $table->id('i_gaji_adm');
                $table->string('n_gaji_admname', 100);
                $table->string('i_gaji_admemail', 100)->unique();
                $table->string('c_gaji_admpswd', 100);
                $table->timestamp('d_gaji_emailverif')->nullable();
                $table->string('d_gaji_retoken', 100)->nullable();
                $table->dateTime('d_entry')->nullable();
                $table->dateTime('d_update')->nullable();
            });
        }

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tmgajiadm');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
