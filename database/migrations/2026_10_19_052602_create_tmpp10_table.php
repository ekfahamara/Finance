
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tmpp10', function (Blueprint $table) {
            $table->char('c_cost', 3);
            $table->char('e_pp10', 10);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tmpp10');
    }
};
    
