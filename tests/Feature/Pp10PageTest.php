<?php

use App\Filament\Pages\Pp10;
use App\Models\Tmemppl;
use App\Models\Tprrmempii;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    Tprrmempii::query()->create(['i_emp' => 'EMP001', 'n_emp' => 'KARYAWAN TEST']);
});

it('renders the pp10 page successfully', function () {
    Livewire::test(Pp10::class)
        ->assertSuccessful()
        ->assertSee('PP10')
        ->assertSee('Data PP10');
});

it('fills employee name when a registered nik is typed', function () {
    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->assertSet('data.n_emp', 'KARYAWAN TEST');
});

it('finds employee name case-insensitively', function () {
    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'emp001')
        ->assertSet('data.n_emp', 'KARYAWAN TEST');
});

it('blocks insert when nik is not registered', function () {
    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'XXXX')
        ->assertSet('data.n_emp', '')
        ->set('data.n_emp_pl', 'PL TEST')
        ->set('data.i_acct_pl', '1234567890')
        ->set('data.n_bank_pl', 'BCA')
        ->set('data.c_type', 'GAJI')
        ->set('data.v_emp_prdpay', 1500000)
        ->set('data.d_start', '2026-01-01')
        ->set('data.d_finish', '2026-12-31')
        ->call('insert');

    expect(Tmemppl::query()->count())->toBe(0);
});

it('inserts a tmemppl row on insert action', function () {
    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->set('data.n_emp_pl', 'PL TEST')
        ->set('data.i_acct_pl', '1234567890')
        ->set('data.n_bank_pl', 'BCA')
        ->set('data.c_type', 'GAJI')
        ->set('data.v_emp_prdpay', 1500000)
        ->set('data.d_start', '2026-01-01')
        ->set('data.d_finish', '2026-12-31')
        ->call('insert');

    expect(Tmemppl::query()->count())->toBe(1);

    $row = Tmemppl::query()->first();
    expect($row->i_emp)->toBe('EMP001');
    expect($row->n_bank_pl)->toBe('BCA');
    expect((float) $row->v_emp_prdpay)->toEqual(1500000.00);
});

it('resets form state on cancel action', function () {
    Livewire::test(Pp10::class)
        ->set('data.i_emp', '130008')
        ->assertSet('data.i_emp', '130008')
        ->call('cancel')
        ->assertSet('data.i_emp', '');
});

it('rejects a c_type value outside GAJI, THR, TBP', function () {
    Livewire::test(Pp10::class)
        ->set('data.i_emp', '130008')
        ->set('data.n_emp_pl', 'PL TEST')
        ->set('data.i_acct_pl', '1234567890')
        ->set('data.n_bank_pl', 'BCA')
        ->set('data.c_type', 'LAIN')
        ->set('data.v_emp_prdpay', 1500000)
        ->set('data.d_start', '2026-01-01')
        ->set('data.d_finish', '2026-12-31')
        ->call('insert')
        ->assertHasFormErrors(['c_type']);

    expect(Tmemppl::query()->count())->toBe(0);
});
