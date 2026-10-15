<?php

use App\Models\Tprrmempii;
use App\Models\Trorg;
use Database\Seeders\TprrmempiiSeeder;
use Database\Seeders\TrorgSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([TrorgSeeder::class, TprrmempiiSeeder::class]);
});

it('assigns every employee a unit from trorg in round-robin order', function () {
    expect(Tprrmempii::query()->count())->toBe(100);
    expect(Tprrmempii::query()->whereNull('c_org_cur')->count())->toBe(0);

    $units = Trorg::query()->orderBy('c_org_cur')->pluck('c_org_cur')->all();

    expect(Tprrmempii::query()->where('i_emp', 'EMP001')->first()->c_org_cur)->toBe($units[0]);
    expect(Tprrmempii::query()->where('i_emp', 'EMP002')->first()->c_org_cur)->toBe($units[1]);
    expect(Tprrmempii::query()->where('i_emp', 'EMP061')->first()->c_org_cur)->toBe($units[60]);
    expect(Tprrmempii::query()->where('i_emp', 'EMP062')->first()->c_org_cur)->toBe($units[0]);

    $invalid = Tprrmempii::query()
        ->whereNotIn('c_org_cur', $units)
        ->count();

    expect($invalid)->toBe(0);
});

it('preserves manually edited units on re-seed while refilling nulls', function () {
    Tprrmempii::query()->where('i_emp', 'EMP001')->update(['c_org_cur' => 'IT5400']);
    Tprrmempii::query()->where('i_emp', 'EMP002')->update(['c_org_cur' => null]);

    $this->seed(TprrmempiiSeeder::class);

    expect(Tprrmempii::query()->where('i_emp', 'EMP001')->first()->c_org_cur)->toBe('IT5400');
    expect(Tprrmempii::query()->where('i_emp', 'EMP002')->first()->c_org_cur)->toBe('CF1000');
});

it('rejects a unit code outside trorg via foreign key', function () {
    Tprrmempii::query()->create(['i_emp' => 'EMPX', 'n_emp' => 'BOGUS', 'c_org_cur' => 'XXXX']);
})->throws(QueryException::class);
