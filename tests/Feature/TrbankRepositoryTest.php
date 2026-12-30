<?php

use App\Models\Trbank;
use App\Repositories\TrbankRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('filters destination banks by branch name', function () {
    Trbank::query()->insert([
        [
            'c_bank' => 'BCA',
            'n_bank' => 'Bank Central Asia',
            'n_bank_branch' => 'Cabang Surabaya',
            'n_city' => 'Surabaya',
        ],
        [
            'c_bank' => 'MANDIRI',
            'n_bank' => 'Bank Mandiri',
            'n_bank_branch' => 'Cabang Jakarta',
            'n_city' => 'Jakarta',
        ],
    ]);

    $banks = app(TrbankRepository::class)
        ->getBankTujuanOptions('Cabang Surabaya');

    expect($banks->pluck('c_bank')->all())->toBe(['BCA']);
});
