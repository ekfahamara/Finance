<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Guard: kolom sudah ditambahkan manual via phpMyAdmin pada DB lama.
        // Untuk DB baru (migrate:fresh) guard ini tidak berpengaruh.
        if (Schema::hasColumn('tmemppl', 'c_org_cur')) {
            return;
        }

        Schema::table('tmemppl', function (Blueprint $table) {
            $table->string('c_org_cur', 6)->nullable()->after('i_emp');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('tmemppl', 'c_org_cur')) {
            DB::statement('ALTER TABLE tmemppl DROP COLUMN c_org_cur');
        }
    }
};
