<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tprrmempii', function (Blueprint $table) {
            $table->string('c_org_cur', 10)->nullable();
            $table->index('c_org_cur');
            $table->foreign('c_org_cur')
                ->references('c_org_cur')
                ->on('trorg')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tprrmempii', function (Blueprint $table) {
            $table->dropForeign(['c_org_cur']);
            $table->dropIndex(['c_org_cur']);
            $table->dropColumn('c_org_cur');
        });
    }
};
