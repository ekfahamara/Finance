<?php

use App\Models\TmbdgtPlafond;
use App\Models\Tmcontr;
use App\Models\Tmpp10;
use App\Models\Tprrmempii;
use App\Models\Trbank;
use App\Models\Trchartacct;
use App\Models\User;
use App\Models\VempSalPay;
use App\Models\VempSalPayEmp;
use App\Models\Vempsalpaylist;
use App\Models\Vororg;
use App\Models\Vpon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('database seeders run successfully', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->count())->toBeGreaterThan(0)
        ->and(Trchartacct::query()->count())->toBeGreaterThan(0)
        ->and(Vpon::query()->count())->toBeGreaterThan(0)
        ->and(Tmcontr::query()->count())->toBeGreaterThan(0)
        ->and(Vororg::query()->count())->toBeGreaterThan(0)
        ->and(TmbdgtPlafond::query()->count())->toBeGreaterThan(0)
        ->and(Trbank::query()->count())->toBeGreaterThan(0)
        ->and(Vempsalpaylist::query()->count())->toBeGreaterThan(0)
        ->and(VempSalPay::query()->count())->toBeGreaterThan(0)
        ->and(VempSalPayEmp::query()->count())->toBeGreaterThan(0)
        ->and(Tprrmempii::query()->count())->toBeGreaterThan(0)
        ->and(Tmpp10::query()->count())->toBe(4);
});

test('seeder tables do not have an id column', function () {
    expect(Schema::hasColumn('tmbdgtplafond', 'id'))->toBeFalse()
        ->and(Schema::hasColumn('tmcontr', 'id'))->toBeFalse()
        ->and(Schema::hasColumn('trchartacct', 'id'))->toBeFalse()
        ->and(Schema::hasColumn('vpon', 'id'))->toBeFalse()
        ->and(Schema::hasColumn('vrorg', 'id'))->toBeFalse()
        ->and(Schema::hasColumn('trpaymentseq', 'id'))->toBeFalse()
        ->and(Schema::hasColumn('tmcashout', 'id'))->toBeFalse()
        ->and(Schema::hasColumn('tmcashoutitem', 'id'))->toBeFalse()
        ->and(Schema::hasColumn('trbank', 'id'))->toBeFalse()
        ->and(Schema::hasColumn('trbankaccttype', 'id'))->toBeFalse()
        ->and(Schema::hasColumn('tmcoh', 'id'))->toBeFalse()
        ->and(Schema::hasColumn('tmgirocek', 'id'))->toBeFalse()
        ->and(Schema::hasColumn('trpay', 'id'))->toBeFalse()
        ->and(Schema::hasColumn('tmowner', 'id'))->toBeFalse()
        ->and(Schema::hasColumn('trorgid', 'id'))->toBeFalse()
        ->and(Schema::hasColumn('trbankgaji', 'id'))->toBeFalse()
        ->and(Schema::hasColumn('vempsalpaylist', 'id'))->toBeFalse()
        ->and(Schema::hasColumn('trorg', 'id'))->toBeFalse()
        ->and(Schema::hasColumn('tmempsalpay', 'id'))->toBeFalse()
        ->and(Schema::hasColumn('vempsalpay', 'id'))->toBeFalse()
        ->and(Schema::hasColumn('vempsalpayemp', 'id'))->toBeFalse()
        ->and(Schema::hasColumn('tprrmempii', 'id'))->toBeFalse()
        ->and(Schema::hasColumn('thempsalref', 'id'))->toBeFalse()
        ->and(Schema::hasColumn('users', 'id'))->toBeTrue();
});
