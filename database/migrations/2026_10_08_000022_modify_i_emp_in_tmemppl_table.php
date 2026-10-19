<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{

    public function up(): void
    {
        DB::statement('ALTER TABLE tmemppl MODIFY i_emp CHAR(10)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE tmemppl MODIFY i_emp CHAR(6)');
    }
};