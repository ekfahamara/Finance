<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = [
        'thempsalref',
        'tmbdgtplafond',
        'tmcashout',
        'tmcashoutitem',
        'tmcoh',
        'tmcontr',
        'tmempsalpay',
        'tmgirocek',
        'tmowner',
        'tprrmempii',
        'trbank',
        'trbankaccttype',
        'trbankgaji',
        'trchartacct',
        'trorg',
        'trorgid',
        'trpay',
        'trpaymentseq',
        'vempsalpay',
        'vempsalpayemp',
        'vempsalpaylist',
        'vpon',
        'vrorg',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'id')) {
                if (DB::getDriverName() !== 'sqlite') {
                    Schema::table($table, function (Blueprint $t) {
                        $t->dropColumn('id');
                    });
                }
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'id')) {
                if (DB::getDriverName() !== 'sqlite') {
                    Schema::table($table, function (Blueprint $t) {
                        $t->id()->first();
                    });
                }
            }
        }
    }
};
